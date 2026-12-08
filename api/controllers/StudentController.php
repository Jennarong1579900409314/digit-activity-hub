<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
require_once dirname(__DIR__, 2) . '/includes/activity_points.php';
require_once dirname(__DIR__, 2) . '/includes/thai_cid.php';
require_once dirname(__DIR__, 2) . '/includes/student_profile_helpers.php';

class StudentController {
    private $pdo;
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    private function requireAdmin() {
        if (empty($_SESSION['admin_logged_in'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized: กรุณาเข้าสู่ระบบผู้ดูแลระบบ']);
            exit;
        }
    }

    private function resolveAuthorizedStudentId($requestData): ?string {
        $isAdmin = !empty($_SESSION['admin_logged_in']);
        $sessionStudentId = trim((string)($_SESSION['student_id'] ?? $_SESSION['portfolio_student_id'] ?? ''));
        $requestedId = trim((string)($requestData['student_id'] ?? ''));
        if ($isAdmin && $requestedId !== '') {
            return $requestedId;
        }
        if ($sessionStudentId === '') {
            return null;
        }
        if ($requestedId !== '' && $requestedId !== $sessionStudentId && !$isAdmin) {
            return '';
        }
        return $sessionStudentId;
    }

    public function exportTranscriptPDF($requestData) {
        $student_id = $this->resolveAuthorizedStudentId($requestData);
        if ($student_id === null) {
            http_response_code(401);
            die("Unauthorized: please sign in first.");
        }
        if ($student_id === '') {
            http_response_code(403);
            die("Forbidden: cannot access another student's transcript.");
        }

        $stmt = $this->pdo->prepare("SELECT * FROM students WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$student) {
            die("Student not found.");
        }

        require_once dirname(__DIR__, 2) . '/includes/activity_summary_helpers.php';

        $stmt = $this->pdo->prepare("SELECT c.*, a.title, a.location, a.hours, a.points, a.date FROM checkins c JOIN activities a ON c.activity_id = a.id WHERE c.student_id = ? ORDER BY a.date ASC");
        $stmt->execute([$student_id]);
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $activityHistory = portfolio_prepare_activity_history($activities);
        $completed_activities = $activityHistory['activities'];
        
        $totalCount = count($completed_activities);
        $totalPoints = 0;
        foreach ($completed_activities as &$item) {
            $item['points'] = normalize_activity_points($item['points'] ?? null);
            $totalPoints += $item['points'];
        }
        unset($item);

        $program_type = $student['program_type'] ?? '';
        $activity_summary = analyze_student_activities($completed_activities, $student_id, $program_type, (bool)($student['allow_other_as_elective'] ?? 0));
        $reqs = $activity_summary['reqs'];

        $man_acts = [];
        $ele_acts = [];
        $other_acts = [];
        $seen_acts = [];

        foreach ($completed_activities as $act) {
            $act_id = $act['activity_id'] ?? $act['id'] ?? 0;
            if (in_array($act_id, $seen_acts)) continue;
            $seen_acts[] = $act_id;

            $act_title = $act['title'] ?? $act['name'] ?? '';
            if (is_activity_match($act_title, $reqs['mandatory_list'])) {
                $man_acts[] = $act;
            } elseif (is_activity_match($act_title, $reqs['elective_list'])) {
                $ele_acts[] = $act;
            } else {
                $other_acts[] = $act;
            }
        }

        $sortByDateAsc = function($a, $b) {
            $date_a = strtotime($a['date'] ?? $a['checkin_time'] ?? '0');
            $date_b = strtotime($b['date'] ?? $b['checkin_time'] ?? '0');
            if ($date_a === $date_b) {
                return ($a['id'] ?? 0) <=> ($b['id'] ?? 0);
            }
            return $date_a <=> $date_b;
        };

        usort($man_acts, $sortByDateAsc);
        usort($ele_acts, $sortByDateAsc);
        usort($other_acts, $sortByDateAsc);

        $getThaiDateFull = function($date_str, $padDay = false, $withEra = false) {
            if (empty($date_str)) return '-';
            $ts = strtotime($date_str);
            if (!$ts) return '-';
            $months = [
                1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
                5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
                9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
            ];
            $d = $padDay ? sprintf('%02d', (int)date('j', $ts)) : (string)(int)date('j', $ts);
            $m = (int)date('n', $ts);
            $y = date('Y', $ts) + 543;
            return $d . ' ' . $months[$m] . ($withEra ? ' พ.ศ. ' : ' ') . $y;
        };

        $renderTable = function($sectionTitle, $acts, $startOnNewPage = false) use ($getThaiDateFull) {
            $visualLen = function($str) {
                $stripped = (string)preg_replace('/[\x{0E31}\x{0E34}-\x{0E3A}\x{0E47}-\x{0E4E}]/u', '', (string)$str);
                $len = mb_strlen($stripped, 'UTF-8');
                $weight = 0.0;
                for ($i = 0; $i < $len; $i++) {
                    $ch = mb_substr($stripped, $i, 1, 'UTF-8');
                    if (preg_match('/[a-z0-9\s.,;:\'"!\-\(\)\/]/', $ch)) {
                        $weight += 0.72;
                    } elseif (preg_match('/[A-Z]/', $ch)) {
                        $weight += 0.88;
                    } else {
                        $weight += 1.0;
                    }
                }
                return (int)round($weight);
            };

            $wrapThaiSegment = null;
            $wrapThaiSegment = function($segment, $maxVisual = 39) use (&$wrapThaiSegment, $visualLen) {
                $segment = trim((string)$segment);
                if ($segment === '' || $visualLen($segment) <= $maxVisual) {
                    return $segment;
                }

                $totalVisual = $visualLen($segment);
                $idealVisual = min($maxVisual, (int)ceil($totalVisual / 2) + 4);
                $minVisual = 12;

                // Prefer meaningful Thai semantic boundaries (works with or without spaces)
                $keywords = [
                    'การสื่อสารและ', 'และการใช้', 'ความสัมพันธ์ระหว่างบุคคล', 'ความสัมพันธ์',
                    'และความรับผิดชอบ', 'สำหรับนักศึกษา', 'ให้แก่นักศึกษา', 'ตามอัตลักษณ์',
                    'ทางเทคโนโลยีสารสนเทศ', 'ด้านเทคโนโลยีสารสนเทศ', 'คณะเทคโนโลยีดิจิทัล',
                    'มหาวิทยาลัยราชภัฏ', 'เพื่อส่งเสริม', 'เพื่อพัฒนา', 'เพื่อเตรียม',
                    'และพัฒนาทักษะ', 'และพัฒนา', 'และเสริมสร้าง', 'และสร้าง', 'ทางเทคโนโลยี',
                    'ด้านเทคโนโลยี', 'ด้านทักษะ', 'สำหรับ', 'ให้แก่', 'ประจำปี', 'ระหว่าง',
                    'เพื่อ', 'เรื่อง', 'ด้าน', 'ทาง', 'และ', 'ในงาน', 'ของ', 'ณ ', 'รุ่นที่', 'ครั้งที่', 'ภาคเรียนที่'
                ];

                $candidates = [];

                // 1. Existing whitespace positions (skip short orphan prefixes like "กิจกรรม ")
                $offset = 0;
                while (($pos = mb_strpos($segment, ' ', $offset, 'UTF-8')) !== false) {
                    $before = trim(mb_substr($segment, 0, $pos, 'UTF-8'));
                    $after = trim(mb_substr($segment, $pos + 1, null, 'UTF-8'));
                    $vBefore = $visualLen($before);
                    $vAfter = $visualLen($after);
                    if ($vBefore >= $minVisual && $vBefore <= $maxVisual && $vAfter >= 5) {
                        $score = abs($vBefore - $idealVisual);
                        $candidates[] = ['score' => $score, 'before' => $before, 'after' => $after];
                    }
                    $offset = $pos + 1;
                }

                // 2. Semantic Thai phrase boundaries (handles long unspaced Thai titles cleanly)
                foreach ($keywords as $kw) {
                    $offset = 0;
                    while (($pos = mb_strpos($segment, $kw, $offset, 'UTF-8')) !== false) {
                        if ($pos > 0) {
                            $before = trim(mb_substr($segment, 0, $pos, 'UTF-8'));
                            $after = trim(mb_substr($segment, $pos, null, 'UTF-8'));
                            $vBefore = $visualLen($before);
                            $vAfter = $visualLen($after);
                            if ($vBefore >= $minVisual && $vBefore <= $maxVisual && $vAfter >= 6) {
                                $score = abs($vBefore - $idealVisual) + 1;
                                $candidates[] = ['score' => $score, 'before' => $before, 'after' => $after];
                            }
                        }
                        $offset = $pos + 1;
                    }
                }

                if (!empty($candidates)) {
                    usort($candidates, function($a, $b) {
                        return $a['score'] <=> $b['score'];
                    });
                    $best = $candidates[0];
                    return $best['before'] . '<br>' . $wrapThaiSegment($best['after'], $maxVisual);
                }

                return $segment;
            };

            $formatThaiTitle = function($title) use ($wrapThaiSegment) {
                $title = trim(preg_replace('/\s+/u', ' ', (string)$title));

                // 1. Dictionary for well-known long curriculum titles (matches with or without space after กิจกรรม)
                $patternReplacements = [
                    '/^(กิจกรรม\s*อบรมเสริมสร้างความรู้และทักษะภาษาอังกฤษ)\s*(สำหรับนักศึกษาแรกรับเข้า)\s*(ให้แก่นักศึกษาคณะเทคโนโลยีดิจิทัล)$/u' => '$1<br>$2$3',
                    '/^(กิจกรรม\s*อบรมเชิงปฏิบัติการเพื่อส่งเสริมและพัฒนา)\s*(ทักษะทางเทคโนโลยีสารสนเทศสำหรับนักศึกษาแรกรับเข้า)$/u' => '$1<br>$2',
                    '/^(กิจกรรม\s*อบรมสัมมนาด้านทักษะการวิเคราะห์\s*เชิงตัวเลข)\s*(การสื่อสารและการใช้เทคโนโลยีสารสนเทศ)$/u' => '$1<br>$2',
                    '/^(กิจกรรม\s*กีฬาสานสัมพันธ์และพัฒนาทักษะ)\s*(ความสัมพันธ์ระหว่างบุคคลและความรับผิดชอบ)$/u' => '$1<br>$2',
                ];
                $matched = false;
                foreach ($patternReplacements as $regex => $rep) {
                    $replaced = preg_replace($regex, $rep, $title, 1, $count);
                    if ($count > 0 && is_string($replaced)) {
                        $title = $replaced;
                        $matched = true;
                        break;
                    }
                }

                // 2. General balanced Thai phrase line wrapping (41 visual chars fits comfortably inside 85mm cell at 14pt)
                if (!$matched) {
                    $title = $wrapThaiSegment($title, 41);
                }

                // Always keep leading "กิจกรรม " glued to the following word so "กิจกรรม" is never orphaned on line 1
                $title = preg_replace('/^กิจกรรม\s+/u', 'กิจกรรม&nbsp;', $title, 1);
                return $title;
            };
            
            $tbody = '';
            $rowNum = 0;
            foreach ($acts as $item) {
                $rowNum++;
                $dateFormatted = $getThaiDateFull($item['date'] ?? $item['checkin_time']);
                $actTitle = htmlspecialchars((string)($item['title'] ?? ''));
                $actTitle = $formatThaiTitle($actTitle);
                $locRaw = trim(preg_replace('/\s+/u', ' ', (string)($item['location'] ?? '')));
                $actLocation = ($locRaw !== '') ? htmlspecialchars($locRaw) : '&nbsp;';
                
                $tbody .= '<tr>
                    <td style="width: 11mm; padding: 2px 3px; font-size: 14pt; color: #000000; vertical-align: top; text-align: center; white-space: nowrap; border: 1px solid #000000; line-height: 1.15;">'.$rowNum.'</td>
                    <td style="width: 85mm; padding: 2px 5px; font-size: 14pt; color: #000000; line-height: 1.15; text-align: left; vertical-align: top; font-weight: normal; border: 1px solid #000000;">'.$actTitle.'</td>
                    <td style="width: 32mm; padding: 2px 4px; font-size: 14pt; color: #000000; vertical-align: top; text-align: center; white-space: nowrap; border: 1px solid #000000; line-height: 1.15;">'.$dateFormatted.'</td>
                    <td style="width: 58mm; padding: 2px 5px; font-size: 14pt; color: #000000; line-height: 1.15; text-align: left; vertical-align: top; font-weight: normal; border: 1px solid #000000;">'.$actLocation.'</td>
                </tr>';
            }
            if (empty($acts)) {
                $tbody = '<tr><td colspan="4" style="width: 186mm; text-align: center; padding: 3px; font-size: 14pt; line-height: 1.15; color: #000000; border: 1px solid #000000;">ยังไม่มีข้อมูลกิจกรรม</td></tr>';
            }
            $pageBreakHtml = $startOnNewPage ? '<pagebreak />' : '';
            $tableMarginStyle = $startOnNewPage ? ' margin-top: 0;' : '';
            return $pageBreakHtml . '
            <table class="table-container" autosize="0" style="width: 186mm; table-layout: fixed;'.$tableMarginStyle.'">
                <colgroup>
                    <col style="width: 11mm;">
                    <col style="width: 85mm;">
                    <col style="width: 32mm;">
                    <col style="width: 58mm;">
                </colgroup>
                <thead>
                    <tr>
                        <th colspan="4" class="section-caption-cell">'.$sectionTitle.'</th>
                    </tr>
                    <tr>
                        <th style="width: 11mm; white-space: nowrap;">ลำดับ</th>
                        <th style="width: 85mm;">ชื่อกิจกรรม</th>
                        <th style="width: 32mm; white-space: nowrap;">วันที่</th>
                        <th style="width: 58mm;">สถานที่</th>
                    </tr>
                </thead>
                <tbody>'.$tbody.'</tbody>
            </table>';
        };

        if (empty($completed_activities)) {
            $tablesHtml = '<table style="width: 100%; margin-top: 14pt;"><tr><td style="text-align:center; padding:16px; color:red;">ไม่มีประวัติการเข้าร่วมกิจกรรม</td></tr></table>';
        } else {
            $tablesHtml = $renderTable('กิจกรรมภาคบังคับที่เข้าร่วม', $man_acts);
            $tablesHtml .= $renderTable('กิจกรรมทางเลือกที่เข้าร่วม', $ele_acts);
            $tablesHtml .= $renderTable('กิจกรรมอื่นๆ', $other_acts);
        }

        $currentDateOnly = $getThaiDateFull(date('Y-m-d'), false);
        $currentDate = $currentDateOnly . ' เวลา ' . date('H:i') . ' น.';
        $issuedDate = $getThaiDateFull(date('Y-m-d'), false, true);
        $buddhistYear = (int)date('Y') + 543;
        $fullName = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
        $majorRaw = trim(preg_replace('/\s+/u', ' ', (string)($student['major'] ?? '')));
        $officialMajorBase = format_official_student_major($majorRaw, false);
        $officialMajor = ($officialMajorBase !== '') ? ('โปรแกรมวิชา' . $officialMajorBase) : '';

        $studentYearNum = (!empty($student['student_id']) && preg_match('/^\d{2}/', (string)$student['student_id']))
            ? (string)calculate_student_year($student['student_id'])
            : '........';

        $affiliationText = ($officialMajor !== '')
            ? ('สังกัด' . htmlspecialchars($officialMajor) . ' คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย')
            : 'สังกัดคณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย';
        $page2StudentSub = htmlspecialchars($fullName) . ' รหัสนักศึกษา&nbsp;' . htmlspecialchars($student['student_id'])
            . ($officialMajor !== '' ? (' (' . htmlspecialchars($officialMajor) . ')') : '');

        // Auto-issue & audit-log sequential certificate number (reuses same number for identical same-day snapshot)
        $certDocNo = 'DIGIT.CRRU 0001/' . $buddhistYear;
        try {
            $transcriptNumHelper = dirname(__DIR__, 2) . '/includes/transcript_number_helper.php';
            if (file_exists($transcriptNumHelper)) {
                require_once $transcriptNumHelper;
                $isAdminIssuer = !empty($_SESSION['admin_logged_in']);
                $certRecord = transcript_number_issue($this->pdo, [
                    'student_id' => (string)$student['student_id'],
                    'student_name' => $fullName,
                    'major' => $officialMajor !== '' ? $officialMajor : $majorRaw,
                    'issued_date' => date('Y-m-d'),
                    'buddhist_year' => $buddhistYear,
                    'mandatory_count' => (int)$activity_summary['mandatory_completed'],
                    'elective_count' => (int)$activity_summary['elective_completed'],
                    'other_count' => count($other_acts),
                    'total_activities' => count($seen_acts),
                    'activity_ids' => $seen_acts,
                    'issued_by_role' => $isAdminIssuer ? 'admin' : 'student',
                    'issued_by_user' => $isAdminIssuer ? (string)($_SESSION['admin_user'] ?? 'admin') : (string)$student['student_id'],
                    'force_new' => $isAdminIssuer && !empty($requestData['reissue']),
                ]);
                if (!empty($certRecord['doc_no'])) {
                    $certDocNo = (string)$certRecord['doc_no'];
                }
            }
        } catch (\Throwable $numErr) {
            error_log('Transcript auto-numbering fallback: ' . $numErr->getMessage());
        }

        $digitLogoFile = dirname(__DIR__, 2) . '/assets/images/digit_logo.png';
        $digitLogoImg = '';
        if (file_exists($digitLogoFile)) {
            $digitLogoSrc = $digitLogoFile;
            if (extension_loaded('gd') && function_exists('imagecreatefrompng')) {
                $srcLogo = @imagecreatefrompng($digitLogoFile);
                if ($srcLogo) {
                    $lw = imagesx($srcLogo);
                    $lh = imagesy($srcLogo);
                    $padX = 16;
                    $padY = 12;
                    $flatLogo = imagecreatetruecolor($lw + ($padX * 2), $lh + ($padY * 2));
                    if ($flatLogo) {
                        $whiteBg = imagecolorallocate($flatLogo, 255, 255, 255);
                        imagefill($flatLogo, 0, 0, $whiteBg);
                        imagealphablending($flatLogo, true);
                        imagecopy($flatLogo, $srcLogo, $padX, $padY, 0, 0, $lw, $lh);
                        ob_start();
                        imagepng($flatLogo, null, 6);
                        $pngData = ob_get_clean();
                        imagedestroy($flatLogo);
                        if ($pngData !== false && $pngData !== '') {
                            $digitLogoSrc = 'data:image/png;base64,' . base64_encode($pngData);
                        }
                    }
                    imagedestroy($srcLogo);
                }
            }
            $digitLogoImg = '<img src="' . htmlspecialchars($digitLogoSrc, ENT_QUOTES, 'UTF-8') . '" style="height: 21mm; width: auto;" alt="DIGIT Logo">';
        }

        require_once '../vendor/autoload.php';

        if (!extension_loaded('mbstring')) {
            http_response_code(500);
            echo json_encode([
                "success" => false,
                "message" => "Server missing PHP mbstring extension. Please enable mbstring before exporting PDF."
            ]);
            return;
        }

        $defaultConfig = (new \Mpdf\Config\ConfigVariables())->getDefaults();
        $fontDirs = $defaultConfig['fontDir'];

        $defaultFontConfig = (new \Mpdf\Config\FontVariables())->getDefaults();
        $fontData = $defaultFontConfig['fontdata'];

        $baseFontsDir = dirname(__DIR__, 2) . '/assets/fonts';

        // Helper function to find existing font filename (case-insensitive & fallback safe for Linux/Windows)
        $findFontFile = function($dir, $candidates, $default) {
            foreach ($candidates as $name) {
                if (file_exists($dir . '/' . $name)) {
                    return $name;
                }
            }
            if (is_dir($dir)) {
                $files = scandir($dir);
                foreach ($files as $file) {
                    foreach ($candidates as $name) {
                        if (strcasecmp($file, $name) === 0) {
                            return $file;
                        }
                    }
                }
            }
            return $default;
        };

        $promptR = $findFontFile($baseFontsDir, ['Prompt-Thin.ttf', 'Prompt-Regular.ttf', 'prompt-thin.ttf', 'prompt-regular.ttf', 'Prompt.ttf', 'prompt.ttf'], 'Prompt-Regular.ttf');
        $promptB = $findFontFile($baseFontsDir, ['Prompt-Bold.ttf', 'prompt-bold.ttf', 'Prompt-Medium.ttf', 'prompt-medium.ttf'], 'Prompt-Bold.ttf');
        $thsarabunR = $findFontFile($baseFontsDir, ['thsarabun.ttf', 'THSarabun.ttf', 'THSarabunNew.ttf', 'thsarabunnew.ttf'], 'thsarabun.ttf');
        $thsarabunB = $findFontFile($baseFontsDir, ['thsarabunb.ttf', 'THSarabun-Bold.ttf', 'THSarabunNew-Bold.ttf', 'thsarabunnew_bold.ttf'], 'thsarabunb.ttf');

        $mpdf = new \Mpdf\Mpdf([
            'fontDir' => array_merge($fontDirs, [
                $baseFontsDir,
                __DIR__ . '/../../assets/fonts',
                rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/') . '/assets/fonts',
                rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/') . '/digit/assets/fonts',
            ]),
            'fontdata' => $fontData + [
                'prompt' => [
                    'R' => $promptR,
                    'B' => $promptB,
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ],
                'thsarabun' => [
                    'R' => $thsarabunR,
                    'B' => $thsarabunB,
                ],
                'thsarabun_otl' => [
                    'R' => $thsarabunR,
                    'B' => $thsarabunB,
                    'useOTL' => 0xFF,
                ],
                'mitr' => [
                    'R' => 'Mitr-Regular.ttf',
                    'B' => 'Mitr-Bold.ttf',
                    'useOTL' => 0xFF,
                    'useKashida' => 75,
                ]
            ],
            'default_font' => 'thsarabun',
            'format' => 'A4',
            'margin_left' => 22.5,
            'margin_right' => 22.5,
            'margin_top' => 22,
            'margin_bottom' => 22,
            'margin_header' => 9,
            'margin_footer' => 8,
            'useDictionaryLBR' => false,
            'jSWord' => 0.4,
            'jSmaxChar' => 0,
            'jSmaxCharLast' => 0,
            'jSmaxWordLast' => 0,
        ]);

        $mpdf->autoScriptToLang = false;
        $mpdf->autoLangToFont = false;
        $mpdf->interpolateImages = true;
        $mpdf->SetFont('thsarabun', '', 16);

        // Native OTL Thai Distribute engine (MS Word "กระจายแบบไทย" equivalent for mPDF):
        // Packs plain Thai word tokens cleanly to printable column width, then applies smooth
        // grapheme-cluster letter-spacing (~65%) + subtle word-spacing (~35%) with useOTL=0xFF so combining
        // vowels/tone marks stay locked to base consonants and compound words never tear apart.
        $packSarabunParagraph = function(array $tokens, float $firstLineMm, float $lineMm, bool $indentFirstLine = true, bool $justifyAllLines = false) use ($mpdf): string {
            $groups = [];
            foreach ($tokens as $raw) {
                if ($raw === '') continue;
                if ($raw === "\n") {
                    $groups[] = "\n";
                    continue;
                }
                $glueToPrev = ($raw[0] === '=');
                if ($glueToPrev) {
                    $raw = substr($raw, 1);
                }
                // Keep Thai maiyamok phrases like "ต่าง ๆ" unstretched across distribution passes via U+00A0
                $raw = str_replace('ต่าง ๆ', "ต่าง\xC2\xA0ๆ", $raw);
                if ($glueToPrev && !empty($groups) && $groups[count($groups) - 1] !== "\n") {
                    $groups[count($groups) - 1] .= $raw;
                } else {
                    $groups[] = $raw;
                }
            }

            $lines = [];
            $cur = '';
            $limit = ($indentFirstLine ? $firstLineMm : $lineMm) - 0.8;
            foreach ($groups as $g) {
                if ($g === "\n") {
                    if (trim($cur) !== '') {
                        $lines[] = rtrim($cur, ' ');
                        $cur = '';
                        $limit = $lineMm - 0.8;
                    }
                    continue;
                }
                $candidate = rtrim($cur . $g, ' ');
                if ($cur !== '' && (float)$mpdf->GetStringWidth($candidate) > $limit) {
                    $lines[] = rtrim($cur, ' ');
                    $cur = ltrim($g, ' ');
                    $limit = $lineMm - 0.8;
                } else {
                    $cur .= $g;
                }
            }
            if (trim($cur) !== '') {
                $lines[] = rtrim($cur, ' ');
            }

            $measureOtlMetrics = function(string $plain) use ($mpdf): array {
                $len = mb_strlen($plain, 'UTF-8');
                $spaces = substr_count($plain, ' ');
                $fallbackSteps = max(1, ($len - 1) + $spaces);
                try {
                    $prevFontFamily = $mpdf->FontFamily;
                    $prevFontStyle = $mpdf->FontStyle;
                    $prevFontSizePt = $mpdf->FontSizePt;
                    $mpdf->SetFont('thsarabun_otl', '', $prevFontSizePt > 0 ? $prevFontSizePt : 16);
                    $mpdf->SetSpacing(0, 0);
                    $rpOtl = new \ReflectionProperty($mpdf, 'otl');
                    $rpOtl->setAccessible(true);
                    $otl = $rpOtl->getValue($mpdf);
                    if (!$otl) {
                        $rpFc = new \ReflectionProperty($mpdf, 'fontCache');
                        $rpFc->setAccessible(true);
                        $otl = new \Mpdf\Otl($mpdf, $rpFc->getValue($mpdf));
                        $rpOtl->setValue($mpdf, $otl);
                    }
                    $shaped = $plain;
                    $otl->applyOTL($shaped, $mpdf->CurrentFont['useOTL'] ?? 0xFF);
                    $otlData = $otl->OTLdata;
                    $baseW = (float)$mpdf->GetStringWidth($shaped, true, $otlData);
                    $unicode = $mpdf->UTF8StringToArray($shaped);
                    $n = count($unicode);
                    $charGaps = 0;
                    $spaceGaps = 0;
                    $gposUnits = 0.0;
                    $upm = (float)($mpdf->CurrentFont['unitsPerEm'] ?? 1000);
                    $gposInfo = $otlData['GPOSinfo'] ?? [];
                    $groupStr = $otlData['group'] ?? '';
                    for ($idx = 0; $idx < $n; $idx++) {
                        if ($idx < $n - 1) {
                            if ($unicode[$idx] == 32) {
                                $spaceGaps++;
                            }
                            if (substr($groupStr, $idx + 1, 1) !== 'M') {
                                $charGaps++;
                            }
                        }
                        if (!empty($gposInfo[$idx]['XAdvanceL'])) {
                            $gposUnits += (float)$gposInfo[$idx]['XAdvanceL'];
                        }
                    }
                    $ptSize = (float)($mpdf->FontSizePt > 0 ? $mpdf->FontSizePt : 16);
                    $gposMm = ($upm > 0) ? (($gposUnits * $ptSize / $upm) * (25.4 / 72.0)) : 0.0;
                    $mpdf->SetFont($prevFontFamily ?: 'thsarabun', $prevFontStyle, $ptSize);
                    return [
                        'ink0' => $baseW + $gposMm,
                        'steps' => max(1, $charGaps + $spaceGaps),
                        'spaces' => $spaceGaps,
                    ];
                } catch (\Throwable $e) {
                    return [
                        'ink0' => (float)$mpdf->GetStringWidth($plain),
                        'steps' => $fallbackSteps,
                        'spaces' => $spaces,
                    ];
                }
            };

            $out = [];
            $total = count($lines);
            foreach ($lines as $i => $linePlain) {
                $isFirst = ($i === 0);
                $isLast = (!$justifyAllLines && $i === $total - 1);
                $lineCls = ($isFirst && $indentFirstLine) ? 'cert-line cert-line-first' : 'cert-line';
                $safe = htmlspecialchars($linePlain, ENT_QUOTES, 'UTF-8');

                if ($isLast) {
                    $out[] = '<div class="' . $lineCls . '">' . $safe . '</div>';
                    continue;
                }

                $targetMm = ($isFirst && $indentFirstLine) ? $firstLineMm : $lineMm;
                $metrics = $measureOtlMetrics($linePlain);
                $actualMm = $metrics['ink0'];
                $slackMm = max(0.0, $targetMm - $actualMm);
                $spaces = $metrics['spaces'];
                $lsFactor = $metrics['steps'];

                // Keep word gaps at clean 1-space width ("เคาะ 1 เคาะ") via uniform Thai Distribute letter-spacing
                // sized against mPDF's exact applyGPOSpdf step count & ink width so right edges align flush.
                $lsMm = min(0.23, $slackMm / $lsFactor);
                $leftover = max(0.0, $slackMm - ($lsMm * $lsFactor));
                $wsMm = ($spaces > 0 && $leftover > 0.05) ? min(0.45, $leftover / $spaces) : 0.0;
                $leftover = max(0.0, $leftover - ($wsMm * $spaces));
                if ($leftover > 0.05) {
                    $lsMm = min(0.28, $lsMm + ($leftover / $lsFactor));
                }

                // Wrap ASCII periods in non-OTL 'thsarabun' so Otl.php (0x2e -> U+200B) never inserts missing-glyph boxes,
                // while inheriting smooth letter-spacing / word-spacing across base Thai glyphs via 'thsarabun_otl'.
                $renderedSafe = preg_replace('/\.+/u', '<span style="font-family: \'thsarabun\';">$0</span>', $safe);

                // Buffer (-18mm) absorbs mPDF's pre-wrap combining-mark width overestimate without affecting rendered ink width
                $out[] = '<div class="' . $lineCls . ' cert-line-just"><span style="font-family: \'thsarabun_otl\'; letter-spacing: ' . number_format($lsMm, 3, '.', '') . 'mm; word-spacing: ' . number_format($wsMm, 3, '.', '') . 'mm;">' . $renderedSafe . '</span></div>';
            }
            return implode('', $out);
        };

        $splitMajorWordTokens = function(string $majorText): array {
            $out = [];
            $parts = preg_split('/\s+/u', trim($majorText), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $dictSplits = [
                'โปรแกรมวิชากราฟิกดีไซน์' => ['โปรแกรมวิชา', 'กราฟิกดีไซน์'],
                'แขนงเทคโนโลยีสื่อดิจิทัล' => ['แขนงเทคโนโลยี', 'สื่อดิจิทัล'],
                'แขนงสื่อศิลปะและการออกแบบ' => ['แขนงสื่อศิลปะ', 'และการออกแบบ'],
                'โปรแกรมวิชาเทคโนโลยีสารสนเทศ' => ['โปรแกรมวิชา', 'เทคโนโลยี', 'สารสนเทศ'],
                'โปรแกรมวิชาวิทยาการคอมพิวเตอร์' => ['โปรแกรมวิชา', 'วิทยาการ', 'คอมพิวเตอร์'],
                'โปรแกรมวิชาวิศวกรรมคอมพิวเตอร์' => ['โปรแกรมวิชา', 'วิศวกรรม', 'คอมพิวเตอร์'],
                'โปรแกรมวิชาเทคโนโลยีดิจิทัลเพื่อธุรกิจ' => ['โปรแกรมวิชา', 'เทคโนโลยี', 'ดิจิทัล', 'เพื่อธุรกิจ'],
            ];
            foreach ($parts as $idx => $p) {
                $subs = $dictSplits[$p] ?? (preg_split('/(?<=โปรแกรมวิชา|สาขาวิชา|แขนง)/u', $p, -1, PREG_SPLIT_NO_EMPTY) ?: [$p]);
                foreach ($subs as $si => $sub) {
                    $isFirstOfAll = ($idx === 0 && $si === 0);
                    $isLastOfPart = ($si === count($subs) - 1);
                    if ($isFirstOfAll) {
                        $out[] = 'สังกัด';
                    }
                    $out[] = $sub . ($isLastOfPart ? ' ' : '');
                }
            }
            return $out;
        };

        $nameTokens = [];
        $nameParts = preg_split('/\s+/u', trim($fullName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($nameParts as $np) {
            $nameTokens[] = $np . ' ';
        }
        $majorTokens = ($officialMajor !== '')
            ? array_merge($splitMajorWordTokens($officialMajor), ['คณะ', 'เทคโนโลยี', 'ดิจิทัล '])
            : ['สังกัด', 'คณะ', 'เทคโนโลยี', 'ดิจิทัล '];

        // Flow Paragraph 1 continuously so Line 1 fills naturally to ~138-145mm (avoiding wide letter-spacing on short Line 1)
        $certPara1Tokens = array_merge(
            ['หนังสือ', 'ฉบับนี้', 'ให้ไว้', 'เพื่อ', 'รับรองว่า '],
            $nameTokens,
            [
                'รหัสนักศึกษา ', '=' . (string)$student['student_id'] . ' ',
                'นักศึกษา', 'ชั้นปีที่ ', '=' . (string)$studentYearNum . ' ',
            ],
            $majorTokens,
            ['มหาวิทยาลัย', '=ราชภัฏเชียงราย']
        );
        $certPara2Tokens = [
            'เป็น', 'ผู้เข้าร่วม', 'โครงการ', 'และ', 'กิจกรรม', "ต่าง\xC2\xA0ๆ ",
            'ที่', 'จัดขึ้น', 'โดย', 'คณะ', 'เทคโนโลยี', 'ดิจิทัล ',
            'ตลอดจน', 'กิจกรรม', 'ที่', 'เป็น', '=ประโยชน์', 'ต่อสังคม', 'และ', 'สาธารณประโยชน์ ',
            'โดย', 'ได้', 'เข้าร่วม', 'กิจกรรม', 'ตาม', 'หลักเกณฑ์', 'และ', 'เงื่อนไข', 'ที่', 'กำหนด ',
            "\n",
            'ทั้งนี้', 'จาก', '=การ', '=เข้าร่วม', '=กิจกรรม', '=ดังกล่าว',
            'เป็น', '=ผู้มี', '=ความประพฤติ', 'เรียบร้อย',
            'มี', 'ความรับผิดชอบ', 'และให้ความร่วมมือ', "\n", 'ในการ', 'ดำเนิน', 'กิจกรรม', 'เป็น', 'อย่างดี'
        ];
        // Content width = 165.0mm (A4 210mm - 22.5mm left - 22.5mm right); Word first-line indent = 1.27cm (12.7mm) -> 152.3mm
        $certPara1Packed = $packSarabunParagraph($certPara1Tokens, 152.3, 165.0, true, false);
        $certPara2Packed = $packSarabunParagraph($certPara2Tokens, 152.3, 165.0, true, false);

        $html = '<style>
            @page {
                margin-top: 22mm;
                margin-right: 22.5mm;
                margin-bottom: 22mm;
                margin-left: 22.5mm;
                margin-header: 14mm;
                margin-footer: 8mm;
                header: html_page1Header;
                footer: html_pageFooter;
            }
            @page tablesPage {
                margin-top: 12mm;
                margin-right: 12mm;
                margin-bottom: 17mm;
                margin-left: 12mm;
                margin-header: 0mm;
                margin-footer: 7mm;
                header: html_emptyHeader;
                footer: html_pageFooter;
            }
            body { font-family: \'thsarabun\', sans-serif; color: #000000; font-size: 14pt; line-height: 1.25; font-weight: normal; }
            
            /* Typography Scale */
            h1, h2, h3, p, span { margin: 0; padding: 0; color: #000000; }
            .fw-bold { font-weight: bold; }
            
            /* Official Certificate Page 1 (16pt body scale synced with user layout) */
            .cert-logo-wrap { text-align: center; margin-bottom: 10pt; }
            .cert-main-title { text-align: center; font-size: 24pt; font-weight: bold; color: #000000; line-height: 1.15; margin-bottom: 1pt; }
            .cert-faculty-sub { text-align: center; font-size: 14pt; font-weight: normal; color: #000000; line-height: 1.2; margin-bottom: 4pt; }
            .cert-header-rule { width: 100%; margin: 0 0 12pt 0; border-bottom: 0.75pt solid #000000; height: 1px; }
            .cert-para-wrap { margin: 0 0 9pt 0; padding: 0; }
            .cert-line { text-align: left; font-size: 16pt; color: #000000; line-height: 1.32; }
            .cert-line-first { margin-left: 1.27cm; }
            .cert-line-just { margin-right: -18mm; }
            .cert-closing-p { text-align: left; text-indent: 1.27cm; font-size: 16pt; color: #000000; line-height: 1.32; margin-top: 2pt; margin-bottom: 12pt; }
            .cert-date-p { text-align: left; margin-left: 3.81cm; font-size: 16pt; color: #000000; line-height: 1.32; margin-bottom: 34pt; }
            .cert-validity-note { text-align: left; font-size: 14pt; font-weight: normal; color: #000000; line-height: 1.25; margin-top: 56pt; }

            /* Page 2+ Activity Summary Header (12mm left/right, 186mm tables, 14pt body scale) */
            .page2-doc-ref { text-align: right; font-size: 12pt; color: #000000; line-height: 1.15; margin-bottom: 1pt; }
            .page2-title { text-align: center; font-size: 16pt; font-weight: bold; color: #000000; line-height: 1.18; margin-bottom: 1pt; }
            .page2-subtitle { text-align: center; font-size: 14pt; color: #000000; line-height: 1.18; margin-bottom: 2pt; }
            .summary-container { margin-top: 4pt; margin-bottom: 2pt; font-size: 14pt; }
            
            /* Activity Tables */
            .section-header { margin-top: 4pt; }
            .section-title { font-size: 14pt; font-weight: bold; }
            
            .table-container { width: 186mm; table-layout: fixed; border-collapse: collapse; margin-top: 3pt; margin-bottom: 2pt; border: none; }
            .table-container th { background-color: #f2f2f2; color: #000000; padding: 2px 5px; text-align: center; font-size: 14pt; font-weight: bold; border: 1px solid #000000; vertical-align: middle; line-height: 1.15; }
            .table-container th.section-caption-cell { background-color: transparent; border: none; border-bottom: 1px solid #000000; text-align: left; padding: 0 0 1pt 0; font-size: 14pt; font-weight: bold; color: #000000; vertical-align: bottom; line-height: 1.15; }
            .table-container td { padding: 2px 5px; font-size: 14pt; color: #000000; vertical-align: top; border: 1px solid #000000; line-height: 1.15; }
        </style>

        <!-- Define Page 1 Header, Empty Page 2+ Header, and Footer for all pages -->
        <htmlpageheader name="page1Header">
            <div style="text-align: right; font-size: 16pt; font-weight: normal; color: #000000; line-height: 1.2;">เลขที่ '.htmlspecialchars($certDocNo).'</div>
        </htmlpageheader>
        <htmlpageheader name="emptyHeader"></htmlpageheader>
        <htmlpagefooter name="pageFooter">
            <table style="width: 100%; font-size: 12pt; color: #000000; border-top: 1px solid #000000; padding-top: 4px; border-collapse: collapse;">
                <tr>
                    <td style="text-align: left; width: 80%; font-size: 12pt; line-height: 1.25; vertical-align: top;">
                        งานกิจการนักศึกษา คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย<br>
                        พิมพ์เมื่อวันที่: '.$currentDate.'
                    </td>
                    <td style="text-align: right; width: 20%; font-size: 12pt; white-space: nowrap; vertical-align: top;">หน้า {PAGENO}/{nb}</td>
                </tr>
            </table>
        </htmlpagefooter>

        <div>
            <!-- Page 1: Official Certificate Layout (Synced with หนังสือรับรองการเข้าร่วมกิจกรรม.docx) -->
            <div class="cert-logo-wrap">'.$digitLogoImg.'</div>
            <div class="cert-main-title">หนังสือรับรองการเข้าร่วมกิจกรรม</div>
            <div class="cert-faculty-sub">คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</div>
            <div class="cert-header-rule"></div>

            <div class="cert-para-wrap">'.$certPara1Packed.'</div>
            <div class="cert-para-wrap">'.$certPara2Packed.'</div>
            <p class="cert-closing-p">จึงออกหนังสือฉบับนี้ไว้เพื่อเป็นหลักฐานรับรองการเข้าร่วมกิจกรรมดังกล่าว</p>
            <div class="cert-date-p">ให้ไว้ ณ วันที่ '.$issuedDate.'</div>

            <table style="width: 100%; border-collapse: collapse; page-break-inside: avoid;">
                <tr>
                    <td style="width: 44%;"></td>
                    <td style="width: 56%; text-align: center; font-size: 16pt; line-height: 1.24; padding-right: 12mm; white-space: nowrap;">ลงชื่อ .......................................................</td>
                </tr>
                <tr>
                    <td style="width: 44%;"></td>
                    <td style="width: 56%; text-align: center; font-size: 16pt; line-height: 1.24; white-space: nowrap;">
                        (อาจารย์กฤษณะ สมควร)<br>
                        รองคณบดีด้านงานประกันคุณภาพและกิจการพิเศษ<br>
                        คณะเทคโนโลยีดิจิทัล<br>
                        มหาวิทยาลัยราชภัฏเชียงราย
                    </td>
                </tr>
            </table>
            <div class="cert-validity-note">หมายเหตุ : เอกสารนี้มีอายุไม่เกิน 90 วัน นับแต่วันที่ออกเอกสาร</div>

            <!-- Page 2+: Full Activity Summary & Tables -->
            <pagebreak page-selector="tablesPage" />
            <div class="page2-doc-ref">เอกสารแนบเลขที่ '.htmlspecialchars($certDocNo).'</div>
            <div class="page2-title">รายละเอียดและสรุปการเข้าร่วมกิจกรรม</div>
            <div class="page2-subtitle">'.$page2StudentSub.'</div>

            '.$tablesHtml.'

            <div class="summary-container" style="page-break-inside: avoid;">
                <p style="margin-bottom: 1pt;"><b>สรุปการเข้าร่วมกิจกรรม:</b></p>
                <p style="padding-left: 1.25cm; line-height: 1.18; font-size: 14pt;">
                    - กิจกรรมบังคับ: กำหนด '.$activity_summary['mandatory_required'].' กิจกรรม / เข้าร่วมแล้ว '.$activity_summary['mandatory_completed'].' กิจกรรม<br>
                    - กิจกรรมทางเลือก: กำหนด '.$activity_summary['elective_required'].' กิจกรรม / เข้าร่วมแล้ว '.$activity_summary['elective_completed'].' กิจกรรม<br>
                    - กิจกรรมอื่นๆ: เข้าร่วมแล้ว '.count($other_acts).' กิจกรรม
                </p>
            </div>
        </div>';

        $mpdf->WriteHTML($html);
        $mpdf->Output('Transcript_'.$student_id.'.pdf', \Mpdf\Output\Destination::INLINE);
    }

    public function getStudents($requestData) {
        $this->requireAdmin();
        // ACTION: getStudents
        $search = trim($requestData['search'] ?? $_POST['search'] ?? '');
        $majorFilter = trim($requestData['major_filter'] ?? $_POST['major_filter'] ?? '');
        $pdpaFilter = trim($requestData['pdpa_filter'] ?? $_POST['pdpa_filter'] ?? '');
        $page = max(1, (int)($requestData['page'] ?? $_POST['page'] ?? 1));
        $limit = max(1, (int)($requestData['limit'] ?? $_POST['limit'] ?? 10));
        $offset = ($page - 1) * $limit;

        $params = [];
        $conditions = ["is_deleted = 0"];

        if ($search !== '') {
            $conditions[] = "(student_id LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR major LIKE ? OR email LIKE ?)";
            $searchParam = "%$search%";
            array_push($params, $searchParam, $searchParam, $searchParam, $searchParam, $searchParam);
        }

        if ($majorFilter !== '') {
            if ($majorFilter === 'เทคโนโลยีสื่อดิจิทัล') {
                $conditions[] = "(major = 'เทคโนโลยีสื่อดิจิทัล' OR major LIKE '%เทคโนโลยีสื่อดิจิทัล%')";
            } elseif ($majorFilter === 'สื่อศิลปะและการออกแบบ') {
                $conditions[] = "(major IN ('สื่อศิลปะและการออกแบบ', 'ศิลปะและการออกแบบ', 'สื่อกราฟิกดีไซน์') OR major LIKE '%สื่อศิลปะและการออกแบบ%')";
            } else {
                $conditions[] = "major = ?";
                $params[] = $majorFilter;
            }
        }

        if ($pdpaFilter === 'accepted' || $pdpaFilter === '1') {
            $conditions[] = "pdpa_accepted = 1";
        } elseif ($pdpaFilter === 'pending' || $pdpaFilter === '0') {
            $conditions[] = "(pdpa_accepted = 0 OR pdpa_accepted IS NULL)";
        }

        $whereClause = "WHERE " . implode(" AND ", $conditions);

        // Get total count
        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM students $whereClause");
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();

        // Get live KPI stats across all active students
        $statsStmt = $this->pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN pdpa_accepted = 1 THEN 1 ELSE 0 END) as pdpa_accepted,
            SUM(CASE WHEN pdpa_accepted = 0 OR pdpa_accepted IS NULL THEN 1 ELSE 0 END) as pdpa_pending,
            COUNT(DISTINCT major) as majors_count
            FROM students WHERE is_deleted = 0");
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        // Get paginated data
        $query = "SELECT * FROM students $whereClause ORDER BY pdpa_accepted DESC, student_id ASC LIMIT $limit OFFSET $offset";
        $stmt = $this->pdo->prepare($query);
        $stmt->execute($params);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $fixMajorStmt = $this->pdo->prepare("UPDATE students SET major = ? WHERE id = ?");
        foreach ($students as &$student) {
            $student['cid'] = export_cid($student['cid'] ?? '');
            $student['nationality_type'] = normalize_nationality_type($student['nationality_type'] ?? infer_nationality_type($student['cid'] ?? '', $student['status'] ?? ''));
            $rawMajor = $student['major'] ?? '';
            $normalizedMajor = normalize_student_major($rawMajor);
            if ($normalizedMajor !== $rawMajor && !empty($student['id'])) {
                try {
                    $fixMajorStmt->execute([$normalizedMajor, $student['id']]);
                } catch (Exception $e) {}
            }
            $student['major'] = $normalizedMajor;
        }
        unset($student);

        echo json_encode(["success" => true, "data" => $students, "total" => $total, "stats" => $stats]);
        return;
    }

    public function getMajors($requestData) {
        // ACTION: getMajors
                try {
                    $stmt = $this->pdo->query("SELECT name FROM majors WHERE is_active = 1 ORDER BY sort_order ASC, name ASC");
                    $majors = $stmt->fetchAll(PDO::FETCH_COLUMN);
                } catch (PDOException $e) {
                    $stmt = $this->pdo->query("SELECT DISTINCT major FROM students WHERE COALESCE(major, '') <> '' ORDER BY major ASC");
                    $majors = $stmt->fetchAll(PDO::FETCH_COLUMN);
                }

                echo json_encode(["success" => true, "data" => $majors]);
                return;
    }

    
    public function toggleAllowOther($requestData) {
        $this->requireAdmin();
        $student_id = $requestData['student_id'] ?? '';
        $allow = (int)($requestData['allow'] ?? 0);
        if (!$student_id) {
            echo json_encode(['success' => false, 'message' => 'Missing student ID']);
            return;
        }
        $stmt = $this->pdo->prepare("UPDATE students SET allow_other_as_elective = ? WHERE student_id = ?");
        $stmt->execute([$allow, $student_id]);
        echo json_encode(['success' => true, 'message' => 'อัปเดตสิทธิ์สำเร็จ']);
    }

    public function importStudents($requestData) {
        $this->requireAdmin();
        // ACTION: importStudents
        $students_json = $requestData['students_json'] ?? '[]';
                $students = json_decode($students_json, true);
                if(!is_array($students) || empty($students)) {
                    echo json_encode(["success" => false, "message" => "ไม่มีข้อมูลนักศึกษาสำหรับนำเข้า"]);
                    return;
                }
        
                $inserted = 0;
                $this->pdo->beginTransaction();
                try {
                    // Using INSERT IGNORE or REPLACE depending on if we want to update. We'll use REPLACE to update existing data.
                    $stmt = $this->pdo->prepare("REPLACE INTO students (student_id, first_name, last_name, group_name, cid, cid_hash, status, major, nationality_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    foreach($students as $s) {
                        if(!empty($s['student_id'])) {
                            $plainCid = trim((string)($s['cid'] ?? ''));
                            $stmt->execute([
                                $s['student_id'], 
                                $s['first_name'], 
                                $s['last_name'], 
                                $s['group_name'], 
                                encrypt_cid($plainCid),
                                cid_lookup_hash($plainCid),
                                $s['status'], 
                                normalize_student_major($s['major'] ?? ''),
                                normalize_nationality_type($s['nationality_type'] ?? infer_nationality_type($plainCid, $s['status'] ?? ''))
                            ]);
                            $inserted++;
                        }
                    }
                    $this->pdo->commit();
                    echo json_encode(["success" => true, "inserted" => $inserted]);
                } catch(Exception $e) {
                    $this->pdo->rollBack();
                    echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการประมวลผลข้อมูลลงฐานข้อมูล"]);
                }
                return;
    }

    public function uploadStudentExcel($requestData) {
        $this->requireAdmin();
        // ACTION: uploadStudentCSV
        if (!isset($_FILES['excelFile'])) {
                    echo json_encode(["success" => false, "message" => "ไม่พบไฟล์ที่อัปโหลด"]);
                    return;
                }
                
                $tmpName = $_FILES['excelFile']['tmp_name'];
                if (!file_exists($tmpName)) {
                    echo json_encode(["success" => false, "message" => "ไฟล์ไม่สมบูรณ์"]);
                    return;
                }
        
                $filename = $_FILES['excelFile']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
                $count = 0;
                $rowNum = 1;
                try {
                    $colMap = [
                        'student_id'   => -1,
                        'citizen_id'   => -1,
                        'pname_th'     => -1,
                        'first_name'   => -1,
                        'last_name'    => -1,
                        'full_name'    => -1,
                        'major'        => -1,
                        'status'       => -1,
                        'email'        => -1,
                        'program_type' => -1
                    ];

                    $detectHeaders = function($headerRow) use (&$colMap) {
                        foreach ($headerRow as $idx => $rawHeader) {
                            $h = mb_strtolower(trim((string)$rawHeader), 'UTF-8');
                            $clean = preg_replace('/[\s_\.\-\/\(\)]+/u', '', $h);

                            if (in_array($clean, ['stdid', 'studentid', 'รหัสนักศึกษา', 'รหัส', 'id', 'studentno', 'code'], true)) {
                                if ($colMap['student_id'] === -1) $colMap['student_id'] = $idx;
                            } elseif (in_array($clean, ['citizenid', 'cid', 'เลขบัตรประชาชน', 'เลขบัตร', 'เลขประจำตัวประชาชน', 'บัตรประชาชน', 'citizenno', 'identificationno', 'nationalid'], true)) {
                                if ($colMap['citizen_id'] === -1) $colMap['citizen_id'] = $idx;
                            } elseif (in_array($clean, ['pnameth', 'คำนำหน้า', 'คำนำหน้านาม', 'คำนำหน้าชื่อ', 'prefix', 'title'], true)) {
                                if ($colMap['pname_th'] === -1) $colMap['pname_th'] = $idx;
                            } elseif (in_array($clean, ['stdfnameth', 'fname', 'firstname', 'ชื่อ', 'ชื่อจริง', 'ชื่อไทย', 'firstnameth'], true)) {
                                if ($colMap['first_name'] === -1) $colMap['first_name'] = $idx;
                            } elseif (in_array($clean, ['stdlnameth', 'lname', 'lastname', 'นามสกุล', 'สกุล', 'นามสกุลไทย', 'lastnameth'], true)) {
                                if ($colMap['last_name'] === -1) $colMap['last_name'] = $idx;
                            } elseif (in_array($clean, ['pnamethstdfnamethstdlnameth', 'fullname', 'ชื่อสกุล', 'ชื่อนามสกุล', 'ชื่อและนามสกุล', 'ชื่อสกุลไทย'], true)) {
                                if ($colMap['full_name'] === -1) $colMap['full_name'] = $idx;
                            } elseif (in_array($clean, ['majnameth', 'major', 'สาขา', 'สาขาวิชา', 'หลักสูตร', 'โปรแกรมวิชา', 'fieldofstudy'], true)) {
                                if ($colMap['major'] === -1) $colMap['major'] = $idx;
                            } elseif (in_array($clean, ['stdstatusnameth', 'status', 'สถานะ', 'สถานภาพ', 'สถานะนักศึกษา', 'studentstatus'], true)) {
                                if ($colMap['status'] === -1) $colMap['status'] = $idx;
                            } elseif (in_array($clean, ['email', 'email', 'อีเมล', 'อีเมล์', 'stdemail', 'mail', 'studentemail'], true)) {
                                if ($colMap['email'] === -1) $colMap['email'] = $idx;
                            } elseif (in_array($clean, ['programtype', 'ประเภทนักศึกษา', 'ภาค', 'ภาคการศึกษา', 'หลักสูตรประเภท'], true)) {
                                if ($colMap['program_type'] === -1) $colMap['program_type'] = $idx;
                            }
                        }
                    };

                    $parseRow = function($data) use (&$colMap) {
                        // 1. Student ID
                        $sid = '';
                        if ($colMap['student_id'] >= 0 && isset($data[$colMap['student_id']])) {
                            $sid = trim((string)$data[$colMap['student_id']]);
                        }
                        if (empty($sid) || !preg_match('/\d{6,}/', $sid)) {
                            foreach ($data as $v) {
                                $vStr = trim((string)$v);
                                if (preg_match('/^\d{8,12}$/', $vStr)) {
                                    $sid = $vStr;
                                    break;
                                }
                            }
                        }

                        // If still empty or looks like header/sequence number:
                        if (empty($sid) || strlen($sid) < 3 || !preg_match('/\d/', $sid)) {
                            return null;
                        }

                        // 2. Email
                        $rowEmail = '';
                        if ($colMap['email'] >= 0 && isset($data[$colMap['email']])) {
                            $rowEmail = trim((string)$data[$colMap['email']]);
                        }
                        if (empty($rowEmail) || strpos($rowEmail, '@') === false) {
                            foreach ($data as $v) {
                                $vStr = trim((string)$v);
                                if (strpos($vStr, '@') !== false && preg_match('/^[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $vStr)) {
                                    $rowEmail = $vStr;
                                    break;
                                }
                            }
                        }

                        // 3. Citizen ID
                        $plainCid = '';
                        if ($colMap['citizen_id'] >= 0 && isset($data[$colMap['citizen_id']])) {
                            $plainCid = trim((string)$data[$colMap['citizen_id']]);
                        }
                        if (empty($plainCid)) {
                            foreach ($data as $v) {
                                $vStr = trim((string)$v);
                                if ($vStr !== $sid && preg_match('/^\d{13}$/', $vStr)) {
                                    $plainCid = $vStr;
                                    break;
                                }
                            }
                        }

                        // 4. Name extraction
                        $pname = $colMap['pname_th'] >= 0 ? trim((string)($data[$colMap['pname_th']] ?? '')) : '';
                        $fname = $colMap['first_name'] >= 0 ? trim((string)($data[$colMap['first_name']] ?? '')) : '';
                        $lname = $colMap['last_name'] >= 0 ? trim((string)($data[$colMap['last_name']] ?? '')) : '';
                        $fullname = $colMap['full_name'] >= 0 ? trim((string)($data[$colMap['full_name']] ?? '')) : '';

                        if (empty($fname) && !empty($fullname)) {
                            $parts = preg_split('/\s+/', trim($fullname));
                            if (count($parts) >= 2) {
                                $fname = $parts[0];
                                $lname = implode(' ', array_slice($parts, 1));
                            } else {
                                $fname = $fullname;
                            }
                        }

                        $firstNameCombined = trim($pname . $fname);
                        if (empty($firstNameCombined)) {
                            $firstNameCombined = trim(($data[2] ?? '') . ($data[3] ?? ''));
                            if (empty($lname)) $lname = trim($data[4] ?? '');
                        }

                        // 5. Major
                        $major = $colMap['major'] >= 0 ? trim((string)($data[$colMap['major']] ?? '')) : trim((string)($data[6] ?? ''));

                        // 6. Status
                        $status = $colMap['status'] >= 0 ? trim((string)($data[$colMap['status']] ?? '')) : trim((string)($data[7] ?? ''));
                        if (empty($status)) $status = 'ปกติ';

                        // 7. Program Type
                        $prog = $colMap['program_type'] >= 0 ? trim((string)($data[$colMap['program_type']] ?? '')) : '';
                        if (empty($prog)) {
                            foreach ($data as $v) {
                                $vStr = trim((string)$v);
                                if (strpos($vStr, 'ภาค') !== false || strpos($vStr, 'เทียบโอน') !== false) {
                                    $prog = $vStr;
                                    break;
                                }
                            }
                        }
                        if (empty($prog)) $prog = 'ภาคปกติ';

                        return [
                            'sid' => $sid,
                            'first_name' => $firstNameCombined,
                            'last_name' => $lname,
                            'plain_cid' => $plainCid,
                            'major' => normalize_student_major($major),
                            'status' => $status,
                            'prog' => $prog,
                            'email' => $rowEmail
                        ];
                    };

                    $this->pdo->beginTransaction();
                    $stmt = $this->pdo->prepare("INSERT INTO students (first_name, last_name, student_id, cid, cid_hash, status, major, nationality_type, avatar_index, program_type, email, is_deleted) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0) 
                        ON DUPLICATE KEY UPDATE 
                            first_name = VALUES(first_name), 
                            last_name = VALUES(last_name), 
                            cid = COALESCE(VALUES(cid), students.cid), 
                            cid_hash = COALESCE(VALUES(cid_hash), students.cid_hash), 
                            status = VALUES(status), 
                            major = VALUES(major), 
                            nationality_type = VALUES(nationality_type), 
                            avatar_index = COALESCE(students.avatar_index, VALUES(avatar_index)), 
                            program_type = VALUES(program_type), 
                            email = COALESCE(NULLIF(VALUES(email), ''), students.email),
                            is_deleted = 0");

                    if (in_array($ext, ['xlsx', 'xlsm'])) {
                        require_once dirname(__DIR__, 2) . '/includes/SimpleXLSX.php';
                        if ($xlsx = \Shuchkin\SimpleXLSX::parse($tmpName)) {
                            $rows = $xlsx->rows();
                            $isFirst = true;
                            foreach ($rows as $rIdx => $data) {
                                $rowNum = $rIdx + 1;
                                if ($isFirst) {
                                    $isFirst = false;
                                    $detectHeaders($data);
                                    continue;
                                }
                                $parsed = $parseRow($data);
                                if (!$parsed) continue;

                                $encryptedCid = !empty($parsed['plain_cid']) ? encrypt_cid($parsed['plain_cid']) : null;
                                $cidHash = !empty($parsed['plain_cid']) ? cid_lookup_hash($parsed['plain_cid']) : null;
                                $natType = infer_nationality_type($parsed['plain_cid'], $parsed['status']);

                                $stmt->execute([
                                    $parsed['first_name'],
                                    $parsed['last_name'],
                                    $parsed['sid'],
                                    $encryptedCid,
                                    $cidHash,
                                    $parsed['status'],
                                    $parsed['major'],
                                    $natType,
                                    rand(0, 139),
                                    $parsed['prog'],
                                    $parsed['email']
                                ]);
                                $count++;
                            }
                        } else {
                            $this->pdo->rollBack();
                            echo json_encode(["success" => false, "message" => "ไม่สามารถอ่านไฟล์ Excel ได้: " . \Shuchkin\SimpleXLSX::parseError()]);
                            return;
                        }
                    } else {
                        // Default CSV logic
                        $raw = file_get_contents($tmpName);
                        $bom = pack('H*','EFBBBF');
                        $raw = preg_replace("/^$bom/", '', $raw);
                        $enc = mb_detect_encoding($raw, 'UTF-8, ASCII', true);
                        if ($enc !== 'UTF-8' && $enc !== 'ASCII') {
                            $raw = @iconv('Windows-874', 'UTF-8//IGNORE', $raw);
                        }
                        file_put_contents($tmpName, $raw);
                        $handle = fopen($tmpName, 'r');
                        
                        $firstCsvRow = fgetcsv($handle);
                        if ($firstCsvRow) {
                            $detectHeaders($firstCsvRow);
                        }
                        
                        $csvRowNum = 1;
                        while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                            $csvRowNum++;
                            $rowNum = $csvRowNum;
                            $parsed = $parseRow($data);
                            if (!$parsed) continue;

                            $encryptedCid = !empty($parsed['plain_cid']) ? encrypt_cid($parsed['plain_cid']) : null;
                            $cidHash = !empty($parsed['plain_cid']) ? cid_lookup_hash($parsed['plain_cid']) : null;
                            $natType = infer_nationality_type($parsed['plain_cid'], $parsed['status']);

                            $stmt->execute([
                                $parsed['first_name'],
                                $parsed['last_name'],
                                $parsed['sid'],
                                $encryptedCid,
                                $cidHash,
                                $parsed['status'],
                                $parsed['major'],
                                $natType,
                                rand(0, 139),
                                $parsed['prog'],
                                $parsed['email']
                            ]);
                            $count++;
                        }
                        fclose($handle);
                    }
        
                    $this->pdo->commit();
                    echo json_encode(["success" => true, "message" => "นำเข้าสำเร็จ $count รายการ!"]);
                } catch(Throwable $e) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    if (isset($handle) && is_resource($handle)) {
                        fclose($handle);
                    }
                    $detailMsg = $e->getMessage();
                    if (strpos($detailMsg, 'Duplicate entry') !== false && preg_match("/Duplicate entry '([^']+)' for key '([^']+)'/", $detailMsg, $m)) {
                        $detailMsg = "พบข้อมูลซ้ำ: '{$m[1]}' ใน ({$m[2]})";
                    }
                    $rowInfo = isset($rowNum) ? " (แถวที่ $rowNum)" : "";
                    echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการประมวลผล{$rowInfo}: {$detailMsg}"]);
                }
                return;
    }

    public function deleteStudent($requestData) {
        $this->requireAdmin();
        // ACTION: deleteStudent
                $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
                if (!$this->verifyStudentEditPin($requestData)) {
                    http_response_code(403);
                    echo json_encode([
                        'success' => false,
                        'requires_passcode' => true,
                        'message' => 'รหัสผ่านยืนยันไม่ถูกต้อง',
                        'csrf_token' => $freshToken,
                    ]);
                    return;
                }
                $studentId = $requestData['student_id'] ?? '';
                if (empty($studentId)) {
                    echo json_encode(['success' => false, 'message' => 'ไม่ระบุรหัสนักศึกษา', 'csrf_token' => $freshToken]);
                    return;
                }
                $stmt = $this->pdo->prepare("UPDATE students SET is_deleted = 1 WHERE student_id = ?");
                if ($stmt->execute([$studentId])) {
                    echo json_encode(['success' => true, 'csrf_token' => $freshToken]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'ลบข้อมูลไม่สำเร็จ', 'csrf_token' => $freshToken]);
                }
                return;
    }

    private const STUDENT_EDIT_PASSCODE = '9999';

    private function verifyStudentEditPin($requestData): bool {
        $provided = trim((string)($requestData['security_pin'] ?? $requestData['passcode'] ?? ''));
        return ($provided !== '' && hash_equals(self::STUDENT_EDIT_PASSCODE, $provided));
    }

    public function verifyStudentEditPasscode($requestData) {
        $this->requireAdmin();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
        if (!$this->verifyStudentEditPin($requestData)) {
            http_response_code(403);
            echo json_encode([
                "success" => false,
                "requires_passcode" => true,
                "message" => "รหัสผ่านสำหรับแก้ไขข้อมูลไม่ถูกต้อง",
                "csrf_token" => $freshToken,
            ]);
            return;
        }
        echo json_encode([
            "success" => true,
            "message" => "ยืนยันรหัสผ่านสำเร็จ",
            "csrf_token" => $freshToken,
        ]);
    }

    public function saveStudent($requestData) {
        $this->requireAdmin();
        // ACTION: saveStudent
        $id = $requestData['id'] ?? '';
        $student_id = $requestData['student_id'] ?? '';

        $isEditingExisting = !empty($id);
        if (!$isEditingExisting && trim((string)$student_id) !== '') {
            $stmtExist = $this->pdo->prepare("SELECT id FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
            $stmtExist->execute([trim((string)$student_id)]);
            if ($stmtExist->fetchColumn()) {
                $isEditingExisting = true;
            }
        }
        if ($isEditingExisting && !$this->verifyStudentEditPin($requestData)) {
            http_response_code(403);
            $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
            echo json_encode([
                "success" => false,
                "requires_passcode" => true,
                "message" => "กรุณากรอกรหัสผ่านยืนยันให้ถูกต้องก่อนแก้ไขข้อมูลนักศึกษา",
                "csrf_token" => $freshToken,
            ]);
            return;
        }

        $first_name = $requestData['first_name'] ?? '';
        $last_name = $requestData['last_name'] ?? '';
        $phone = $requestData['phone'] ?? '';
        $email = trim((string)($requestData['email'] ?? ''));
        $cid = trim((string)($requestData['cid'] ?? ''));
        $cidProvided = $cid !== '';
        $protected_cid = '';
        $cid_hash = '';
        $status = $requestData['status'] ?? '';
        $major = normalize_student_major($requestData['major'] ?? '');
        $program_type = $requestData['program_type'] ?? '';
        $password = $requestData['password'] ?? '';
        $nationality_type = normalize_nationality_type($requestData['nationality_type'] ?? infer_nationality_type($cid, $status));
        $isForeignStudent = $nationality_type === 'foreign';
        $pdpa_accepted = isset($requestData['pdpa_accepted']) ? (int)$requestData['pdpa_accepted'] : null;

        if (!$student_id || !$first_name) {
            echo json_encode(["success" => false, "message" => "รหัสนักศึกษาและชื่อเป็นข้อมูลบังคับ"]);
            return;
        }

        if ($cidProvided) {
            if ($isForeignStudent) {
                if (!is_exchange_student_document($cid)) {
                    echo json_encode(["success" => false, "message" => "รหัสนักเรียนแลกเปลี่ยนต้องเป็นตัวอักษรหรือตัวเลข 4-32 ตัว"]);
                    return;
                }
            } else {
                $cidError = validate_thai_cid($cid);
                if ($cidError === 'format') {
                    echo json_encode(["success" => false, "message" => "เลขบัตรประชาชนต้องเป็นตัวเลข 13 หลัก"]);
                    return;
                }
                if ($cidError === 'checksum') {
                    echo json_encode(["success" => false, "message" => "เลขบัตรประชาชนไม่ถูกต้องตามรูปแบบ"]);
                    return;
                }
            }

            $protected_cid = encrypt_cid($cid);
            $cid_hash = cid_lookup_hash($cid);
            $duplicateStmt = $this->pdo->prepare("SELECT id FROM students WHERE cid_hash = ? AND id <> ? AND is_deleted = 0 LIMIT 1");
            $duplicateStmt->execute([$cid_hash, (int)($id ?: 0)]);
            if ($duplicateStmt->fetch(PDO::FETCH_ASSOC)) {
                echo json_encode(["success" => false, "message" => "เลขบัตรประชาชนหรือรหัสนักเรียนแลกเปลี่ยนนี้ถูกใช้กับนักศึกษาคนอื่นแล้ว"]);
                return;
            }
        }

        if ($id) {
            // Update
            $fields = ["first_name=?", "last_name=?", "phone=?", "email=?", "student_id=?", "status=?", "major=?", "program_type=?", "nationality_type=?"];
            $params = [$first_name, $last_name, $phone, $email, $student_id, $status, $major, $program_type, $nationality_type];

            if ($cidProvided) {
                // Check if CID hasn't changed
                $stmtCheck = $this->pdo->prepare("SELECT cid_hash FROM students WHERE id = ?");
                $stmtCheck->execute([$id]);
                $current_hash = $stmtCheck->fetchColumn();
                
                if ($current_hash !== $cid_hash) {
                    $fields[] = "cid=?";
                    $fields[] = "cid_hash=?";
                    $params[] = $protected_cid;
                    $params[] = $cid_hash;
                }
            }

            if (!empty($password)) {
                $fields[] = "password=?";
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }

            if ($pdpa_accepted !== null) {
                $fields[] = "pdpa_accepted=?";
                $params[] = $pdpa_accepted;
                if ($pdpa_accepted === 1) {
                    $fields[] = "pdpa_accepted_at=COALESCE(pdpa_accepted_at, NOW())";
                } else {
                    $fields[] = "pdpa_accepted_at=NULL";
                }
            }

            $params[] = $id;
            $stmt = $this->pdo->prepare("UPDATE students SET " . implode(", ", $fields) . " WHERE id=?");
            $stmt->execute($params);
            echo json_encode(["success" => true, "message" => "อัปเดตข้อมูลสำเร็จ"]);
        } else {
            // Insert
            $hashed_password = !empty($password) ? password_hash($password, PASSWORD_DEFAULT) : null;
            $pdpaVal = ($pdpa_accepted === 1) ? 1 : 0;
            $pdpaTime = ($pdpa_accepted === 1) ? date('Y-m-d H:i:s') : null;
            
            // Generate unique avatar_index for this major
            $stmt = $this->pdo->prepare("SELECT IFNULL(MAX(avatar_index), -1) + 1 FROM students WHERE major = ?");
            $stmt->execute([$major]);
            $avatar_index = $stmt->fetchColumn();
            
            $stmt = $this->pdo->prepare("INSERT INTO students (first_name, last_name, phone, email, student_id, cid, cid_hash, status, major, program_type, nationality_type, password, avatar_index, pdpa_accepted, pdpa_accepted_at, is_deleted) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0) ON DUPLICATE KEY UPDATE first_name=VALUES(first_name), last_name=VALUES(last_name), phone=VALUES(phone), email=COALESCE(NULLIF(VALUES(email), ''), email), cid=COALESCE(NULLIF(VALUES(cid), ''), cid), cid_hash=COALESCE(NULLIF(VALUES(cid_hash), ''), cid_hash), status=VALUES(status), major=VALUES(major), program_type=VALUES(program_type), nationality_type=VALUES(nationality_type), password=COALESCE(VALUES(password), password), pdpa_accepted=VALUES(pdpa_accepted), pdpa_accepted_at=COALESCE(pdpa_accepted_at, VALUES(pdpa_accepted_at)), is_deleted=0");
            $stmt->execute([$first_name, $last_name, $phone, $email, $student_id, $protected_cid, $cid_hash, $status, $major, $program_type, $nationality_type, $hashed_password, $avatar_index, $pdpaVal, $pdpaTime]);
            echo json_encode(["success" => true, "message" => "เพิ่มข้อมูลสำเร็จ"]);
        }
        return;
    }

    public function toggleStudentPdpa($requestData) {
        $this->requireAdmin();
        $student_id = trim((string)($requestData['student_id'] ?? ''));
        $id = (int)($requestData['id'] ?? 0);
        $status = isset($requestData['pdpa_accepted']) ? (int)$requestData['pdpa_accepted'] : null;

        if (!$student_id && !$id) {
            echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลนักศึกษาที่ระบุ"]);
            return;
        }

        if ($id > 0) {
            $stmt = $this->pdo->prepare("SELECT id, student_id, first_name, last_name, pdpa_accepted FROM students WHERE id = ? AND is_deleted = 0");
            $stmt->execute([$id]);
        } else {
            $stmt = $this->pdo->prepare("SELECT id, student_id, first_name, last_name, pdpa_accepted FROM students WHERE student_id = ? AND is_deleted = 0");
            $stmt->execute([$student_id]);
        }
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$student) {
            echo json_encode(["success" => false, "message" => "ไม่พบนิสิต/นักศึกษาในระบบ"]);
            return;
        }

        $newStatus = ($status !== null) ? $status : (($student['pdpa_accepted'] == 1) ? 0 : 1);
        $pdpaTime = ($newStatus == 1) ? date('Y-m-d H:i:s') : null;

        $updateStmt = $this->pdo->prepare("UPDATE students SET pdpa_accepted = ?, pdpa_accepted_at = ? WHERE id = ?");
        $updateStmt->execute([$newStatus, $pdpaTime, $student['id']]);

        // Fetch updated stats
        $statsStmt = $this->pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN pdpa_accepted = 1 THEN 1 ELSE 0 END) as pdpa_accepted,
            SUM(CASE WHEN pdpa_accepted = 0 OR pdpa_accepted IS NULL THEN 1 ELSE 0 END) as pdpa_pending,
            COUNT(DISTINCT major) as majors_count
            FROM students WHERE is_deleted = 0");
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $name = trim($student['first_name'] . ' ' . $student['last_name']);
        echo json_encode([
            "success" => true,
            "message" => $newStatus == 1 
                ? "บันทึกการยินยอม PDPA สำหรับ {$name} เรียบร้อยแล้ว" 
                : "ปรับสถานะ PDPA สำหรับ {$name} เป็นยังไม่ยินยอมเรียบร้อยแล้ว",
            "student_id" => $student['student_id'],
            "pdpa_accepted" => $newStatus,
            "pdpa_accepted_at" => $pdpaTime,
            "stats" => $stats
        ]);
        return;
    }

    public function syncStudentsFromPdpa($requestData) {
        $this->requireAdmin();
        $includeAllCheckins = !empty($requestData['include_all_checkins']);
        $totalScanned = 0;
        $importedCount = 0;
        $updatedCount = 0;
        $breakdown = [
            'alumni' => ['scanned' => 0, 'imported' => 0, 'updated' => 0],
            'checkins' => ['scanned' => 0, 'imported' => 0, 'updated' => 0],
            'grievances' => ['scanned' => 0, 'imported' => 0, 'updated' => 0],
        ];

        // 1. Alumni Network Consents
        try {
            $stmt = $this->pdo->query("SELECT student_id, citizen_id, first_name, last_name, nickname, major, program_type, contact_email, contact_phone, profile_image, pdpa_consent_date, created_at FROM alumni WHERE pdpa_consent = 1 AND is_deleted = 0");
            $alumniRecords = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($alumniRecords as $row) {
                $sid = trim((string)($row['student_id'] ?? ''));
                if (!$sid) continue;
                $totalScanned++;
                $breakdown['alumni']['scanned']++;

                $chk = $this->pdo->prepare("SELECT id, first_name, last_name, email, phone, major, status, pdpa_accepted, cid FROM students WHERE student_id = ? LIMIT 1");
                $chk->execute([$sid]);
                $existing = $chk->fetch(PDO::FETCH_ASSOC);

                $pdpaDate = !empty($row['pdpa_consent_date']) ? $row['pdpa_consent_date'] : (!empty($row['created_at']) ? $row['created_at'] : date('Y-m-d H:i:s'));
                $normMajor = normalize_student_major($row['major'] ?? '');
                $rawCid = trim((string)($row['citizen_id'] ?? ''));
                $protCid = !empty($rawCid) ? encrypt_cid($rawCid) : null;
                $cidHash = !empty($rawCid) ? cid_lookup_hash($rawCid) : null;

                if ($existing) {
                    $upFields = ["pdpa_accepted = 1", "pdpa_accepted_at = COALESCE(pdpa_accepted_at, ?)"];
                    $upParams = [$pdpaDate];

                    if (empty($existing['first_name']) && !empty($row['first_name'])) {
                        $upFields[] = "first_name = ?";
                        $upParams[] = $row['first_name'];
                    }
                    if (empty($existing['last_name']) && !empty($row['last_name'])) {
                        $upFields[] = "last_name = ?";
                        $upParams[] = $row['last_name'];
                    }
                    if (!empty($normMajor) && empty($existing['major'])) {
                        $upFields[] = "major = ?";
                        $upParams[] = $normMajor;
                    }
                    if (!empty($row['contact_email']) && empty($existing['email'])) {
                        $upFields[] = "email = ?";
                        $upParams[] = $row['contact_email'];
                    }
                    if (!empty($row['contact_phone']) && empty($existing['phone'])) {
                        $upFields[] = "phone = ?";
                        $upParams[] = $row['contact_phone'];
                    }
                    if (!empty($protCid) && empty($existing['cid'])) {
                        $upFields[] = "cid = ?, cid_hash = ?";
                        $upParams[] = $protCid;
                        $upParams[] = $cidHash;
                    }
                    if (empty($existing['status']) || $existing['status'] === 'ปกติ') {
                        $upFields[] = "status = 'สำเร็จการศึกษา'";
                    }

                    $upParams[] = $existing['id'];
                    $this->pdo->prepare("UPDATE students SET " . implode(", ", $upFields) . " WHERE id = ?")->execute($upParams);
                    $updatedCount++;
                    $breakdown['alumni']['updated']++;
                } else {
                    // New student import
                    $ins = $this->pdo->prepare("INSERT INTO students 
                        (student_id, first_name, last_name, nickname, email, phone, cid, cid_hash, status, faculty, major, program_type, profile_image, pdpa_accepted, pdpa_accepted_at, is_deleted)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'สำเร็จการศึกษา', 'คณะเทคโนโลยีดิจิทัล', ?, ?, ?, 1, ?, 0)");
                    $ins->execute([
                        $sid,
                        $row['first_name'] ?: 'ศิษย์เก่า',
                        $row['last_name'] ?: 'รหัส ' . $sid,
                        $row['nickname'] ?: null,
                        $row['contact_email'] ?: null,
                        $row['contact_phone'] ?: null,
                        $protCid,
                        $cidHash,
                        $normMajor,
                        $row['program_type'] ?: '4_year',
                        $row['profile_image'] ?: null,
                        $pdpaDate
                    ]);
                    $importedCount++;
                    $breakdown['alumni']['imported']++;
                }
            }
        } catch (\Throwable $e) {
            error_log("syncStudentsFromPdpa alumni error: " . $e->getMessage());
        }

        // 2. Student Grievances (Direct Student Appeals)
        try {
            $stmt = $this->pdo->query("SELECT student_id, student_name, student_email, student_phone, MIN(created_at) as created_at FROM student_grievances WHERE is_anonymous = 0 AND student_id IS NOT NULL AND student_id != '' GROUP BY student_id");
            $grievances = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($grievances as $row) {
                $sid = trim((string)($row['student_id'] ?? ''));
                if (!$sid) continue;
                $totalScanned++;
                $breakdown['grievances']['scanned']++;

                $chk = $this->pdo->prepare("SELECT id, first_name, last_name, email, phone, pdpa_accepted FROM students WHERE student_id = ? LIMIT 1");
                $chk->execute([$sid]);
                $existing = $chk->fetch(PDO::FETCH_ASSOC);

                $pdpaDate = !empty($row['created_at']) ? $row['created_at'] : date('Y-m-d H:i:s');
                $nameParts = preg_split('/\s+/', trim((string)($row['student_name'] ?? '')), 2);
                $fn = $nameParts[0] ?? '';
                $ln = $nameParts[1] ?? '';

                if ($existing) {
                    $upFields = ["pdpa_accepted = 1", "pdpa_accepted_at = COALESCE(pdpa_accepted_at, ?)"];
                    $upParams = [$pdpaDate];

                    if (!empty($row['student_email']) && empty($existing['email'])) {
                        $upFields[] = "email = ?";
                        $upParams[] = $row['student_email'];
                    }
                    if (!empty($row['student_phone']) && empty($existing['phone'])) {
                        $upFields[] = "phone = ?";
                        $upParams[] = $row['student_phone'];
                    }
                    $upParams[] = $existing['id'];
                    $this->pdo->prepare("UPDATE students SET " . implode(", ", $upFields) . " WHERE id = ?")->execute($upParams);
                    $updatedCount++;
                    $breakdown['grievances']['updated']++;
                } else if ($fn !== '') {
                    $ins = $this->pdo->prepare("INSERT INTO students 
                        (student_id, first_name, last_name, email, phone, status, faculty, pdpa_accepted, pdpa_accepted_at, is_deleted)
                        VALUES (?, ?, ?, ?, ?, 'ปกติ', 'คณะเทคโนโลยีดิจิทัล', 1, ?, 0)");
                    $ins->execute([
                        $sid,
                        $fn,
                        $ln ?: 'รหัส ' . $sid,
                        $row['student_email'] ?: null,
                        $row['student_phone'] ?: null,
                        $pdpaDate
                    ]);
                    $importedCount++;
                    $breakdown['grievances']['imported']++;
                }
            }
        } catch (\Throwable $e) {
            error_log("syncStudentsFromPdpa grievances error: " . $e->getMessage());
        }

        // 3. Activity Check-ins (Consented or Walk-ins)
        try {
            $chkSql = $includeAllCheckins 
                ? "SELECT student_id, student_name, student_cid, student_major, program_type, MIN(checkin_time) as checkin_time FROM checkins GROUP BY student_id"
                : "SELECT student_id, student_name, student_cid, student_major, program_type, MIN(checkin_time) as checkin_time FROM checkins WHERE pdpa_accepted = 1 GROUP BY student_id";
            
            $stmt = $this->pdo->query($chkSql);
            $checkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($checkins as $row) {
                $sid = trim((string)($row['student_id'] ?? ''));
                if (!$sid) continue;
                $totalScanned++;
                $breakdown['checkins']['scanned']++;

                $chk = $this->pdo->prepare("SELECT id, first_name, last_name, major, pdpa_accepted, cid FROM students WHERE student_id = ? LIMIT 1");
                $chk->execute([$sid]);
                $existing = $chk->fetch(PDO::FETCH_ASSOC);

                $pdpaDate = !empty($row['checkin_time']) ? $row['checkin_time'] : date('Y-m-d H:i:s');
                $normMajor = normalize_student_major($row['student_major'] ?? '');
                $rawCid = trim((string)($row['student_cid'] ?? ''));
                $protCid = !empty($rawCid) ? encrypt_cid($rawCid) : null;
                $cidHash = !empty($rawCid) ? cid_lookup_hash($rawCid) : null;

                $nameParts = preg_split('/\s+/', trim((string)($row['student_name'] ?? '')), 2);
                $fn = $nameParts[0] ?? '';
                $ln = $nameParts[1] ?? '';

                if ($existing) {
                    $upFields = ["pdpa_accepted = 1", "pdpa_accepted_at = COALESCE(pdpa_accepted_at, ?)"];
                    $upParams = [$pdpaDate];

                    if (empty($existing['first_name']) && !empty($fn)) {
                        $upFields[] = "first_name = ?";
                        $upParams[] = $fn;
                    }
                    if (empty($existing['last_name']) && !empty($ln)) {
                        $upFields[] = "last_name = ?";
                        $upParams[] = $ln;
                    }
                    if (!empty($normMajor) && empty($existing['major'])) {
                        $upFields[] = "major = ?";
                        $upParams[] = $normMajor;
                    }
                    if (!empty($protCid) && empty($existing['cid'])) {
                        $upFields[] = "cid = ?, cid_hash = ?";
                        $upParams[] = $protCid;
                        $upParams[] = $cidHash;
                    }
                    $upParams[] = $existing['id'];
                    $this->pdo->prepare("UPDATE students SET " . implode(", ", $upFields) . " WHERE id = ?")->execute($upParams);
                    $updatedCount++;
                    $breakdown['checkins']['updated']++;
                } else if ($fn !== '') {
                    $ins = $this->pdo->prepare("INSERT INTO students 
                        (student_id, first_name, last_name, cid, cid_hash, status, faculty, major, program_type, pdpa_accepted, pdpa_accepted_at, is_deleted)
                        VALUES (?, ?, ?, ?, ?, 'ปกติ', 'คณะเทคโนโลยีดิจิทัล', ?, ?, 1, ?, 0)");
                    $ins->execute([
                        $sid,
                        $fn,
                        $ln ?: 'รหัส ' . $sid,
                        $protCid,
                        $cidHash,
                        $normMajor,
                        $row['program_type'] ?: 'ภาคปกติ',
                        $pdpaDate
                    ]);
                    $importedCount++;
                    $breakdown['checkins']['imported']++;
                }
            }
        } catch (\Throwable $e) {
            error_log("syncStudentsFromPdpa checkins error: " . $e->getMessage());
        }

        // Fetch updated KPI stats
        $statsStmt = $this->pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN pdpa_accepted = 1 THEN 1 ELSE 0 END) as pdpa_accepted,
            SUM(CASE WHEN pdpa_accepted = 0 OR pdpa_accepted IS NULL THEN 1 ELSE 0 END) as pdpa_pending,
            COUNT(DISTINCT major) as majors_count
            FROM students WHERE is_deleted = 0");
        $stats = $statsStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        echo json_encode([
            "success" => true,
            "message" => "นำเข้าและซิงค์ข้อมูลจากผู้ยินยอม PDPA เรียบร้อยแล้ว (นำเข้าใหม่ {$importedCount} คน, อัปเดตสถานะ {$updatedCount} คน)",
            "data" => [
                "total_scanned" => $totalScanned,
                "imported_count" => $importedCount,
                "updated_count" => $updatedCount,
                "breakdown" => $breakdown
            ],
            "stats" => $stats
        ]);
        return;
    }

    public function previewStudentsByPrefix($requestData) {
        $this->requireAdmin();
        $prefix = trim($requestData['prefix'] ?? '');
        if (empty($prefix)) {
            echo json_encode(['success' => false, 'message' => 'Prefix is required.']);
            return;
        }
        $stmt = $this->pdo->prepare("SELECT student_id, first_name, last_name, major FROM students WHERE student_id LIKE ? AND is_deleted = 0 ORDER BY student_id ASC LIMIT 1000");
        $stmt->execute([$prefix . '%']);
        $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'count' => count($students), 'students' => $students]);
        return;
    }

    public function deleteStudentsByIds($requestData) {
        $this->requireAdmin();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
        if (!$this->verifyStudentEditPin($requestData)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'requires_passcode' => true,
                'message' => 'รหัสผ่านยืนยันไม่ถูกต้อง',
                'csrf_token' => $freshToken,
            ]);
            return;
        }
        $ids = $requestData['ids'] ?? [];
        if (empty($ids) || !is_array($ids)) {
            echo json_encode(['success' => false, 'message' => 'No students selected.', 'csrf_token' => $freshToken]);
            return;
        }
        
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("UPDATE students SET is_deleted = 1 WHERE student_id IN ($placeholders) AND is_deleted = 0");
        if ($stmt->execute($ids)) {
            $count = $stmt->rowCount();
            echo json_encode(['success' => true, 'count' => $count, 'csrf_token' => $freshToken]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete students.', 'csrf_token' => $freshToken]);
        }
        return;
    }

    
    public function deleteStudentsBySearch($requestData) {
        $this->requireAdmin();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
        if (!$this->verifyStudentEditPin($requestData)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'requires_passcode' => true,
                'message' => 'รหัสผ่านยืนยันไม่ถูกต้อง',
                'csrf_token' => $freshToken,
            ]);
            return;
        }
        $search = trim($requestData['search'] ?? '');
        if (empty($search)) {
            echo json_encode(['success' => false, 'message' => 'Search term is required.', 'csrf_token' => $freshToken]);
            return;
        }
        
        $searchTerm = '%' . $search . '%';
        $whereClause = "(student_id LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
        
        $stmt = $this->pdo->prepare("UPDATE students SET is_deleted = 1 WHERE $whereClause AND is_deleted = 0");
        if ($stmt->execute([$searchTerm, $searchTerm, $searchTerm])) {
            $count = $stmt->rowCount();
            echo json_encode(['success' => true, 'count' => $count, 'csrf_token' => $freshToken]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete students.', 'csrf_token' => $freshToken]);
        }
        return;
    }

    public function deleteAllStudents($requestData) {
        $this->requireAdmin();
        // ACTION: deleteAllStudents
                $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
                if (!$this->verifyStudentEditPin($requestData)) {
                    http_response_code(403);
                    echo json_encode([
                        'success' => false,
                        'requires_passcode' => true,
                        'message' => 'รหัสผ่านยืนยันไม่ถูกต้อง',
                        'csrf_token' => $freshToken,
                    ]);
                    return;
                }
                $stmt = $this->pdo->prepare("UPDATE students SET is_deleted = 1 WHERE is_deleted = 0");
                if ($stmt->execute()) {
                    echo json_encode(['success' => true, 'csrf_token' => $freshToken]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'ลบข้อมูลไม่สำเร็จ', 'csrf_token' => $freshToken]);
                }
                return;
    }

    public function getStudentData($requestData) {
        // ACTION: getStudentData
        $input_id = trim((string)($requestData['student_id'] ?? ($_SESSION['student_id'] ?? '')));
                if (!$input_id) {
                    echo json_encode(["success" => false, "message" => "Missing student ID or CID"]);
                    return;
                }
        
                // Get student info by student_id or cid
                $search_cid_hash = '';
                if (is_plain_thai_cid($input_id)) {
                    $search_cid_hash = cid_lookup_hash($input_id);
                }
                $stmt = $this->pdo->prepare("SELECT * FROM students WHERE student_id = ? OR cid_hash = ?");
                $stmt->execute([$input_id, $search_cid_hash]);
                $student_info = $stmt->fetch(PDO::FETCH_ASSOC);
        
                if (!$student_info) {
                    echo json_encode([
                        "success" => false, 
                        "code" => "student_not_found",
                        "message" => "ไม่พบข้อมูลในระบบ กรุณาสมัครการใช้งานก่อน"
                    ]);
                    return;
                }
        
                // Use the actual student_id from database
                $student_id = $student_info['student_id'];
                $normalizedMajor = normalize_student_major($student_info['major'] ?? '');

                $studentPayload = [
                    "id" => $student_id,
                    "name" => trim($student_info['first_name'] . ' ' . $student_info['last_name']),
                    "major" => $normalizedMajor !== '' ? $normalizedMajor : 'ไม่ระบุ',
                    "program_type" => $student_info['program_type'] ?? null,
                    "faculty" => trim((string)($student_info['faculty'] ?? ''))
                ];

                $basePayload = [
                    "student" => $studentPayload,
                    "student_id" => $student_id,
                    "first_name" => $student_info['first_name'] ?? '',
                    "last_name" => $student_info['last_name'] ?? '',
                    "major" => $normalizedMajor !== '' ? $normalizedMajor : 'ไม่ระบุ',
                    "avatar_index" => $student_info['avatar_index'] ?? 0
                ];

                if (!empty($requestData['activity_id'])) {
                    $actId = $requestData['activity_id'];
                    $stmt_chk = $this->pdo->prepare("SELECT COUNT(*) FROM checkins WHERE activity_id = ? AND student_id = ?");
                    $stmt_chk->execute([$actId, $student_id]);
                    $has_checked_in = $stmt_chk->fetchColumn() > 0;

                    $stmt_eval = $this->pdo->prepare("SELECT COUNT(*) FROM evaluations WHERE activity_id = ? AND student_id = ?");
                    $stmt_eval->execute([$actId, $student_id]);
                    $has_evaluated = $stmt_eval->fetchColumn() > 0;

                    $basePayload['checkin_status'] = [
                        'has_checked_in' => $has_checked_in,
                        'has_evaluated' => $has_evaluated,
                    ];
                }

                $isOwnSession = isset($_SESSION['student_logged_in'], $_SESSION['student_id'])
                    && $_SESSION['student_logged_in'] === true
                    && (string)$_SESSION['student_id'] === (string)$student_id;

                if (!$isOwnSession) {
                    echo json_encode([
                        "success" => true,
                        "data" => $basePayload
                    ]);
                    return;
                }
        
                // Get Checkins with Activity Details
                $stmt = $this->pdo->prepare("
                    SELECT c.*, a.title, a.hours, a.date 
                    FROM checkins c 
                    JOIN activities a ON c.activity_id = a.id 
                    WHERE c.student_id = ? 
                    ORDER BY c.checkin_time DESC
                ");
                $stmt->execute([$student_id]);
                $checkins = $stmt->fetchAll();
        
                // Calculate total hours
                $totalHours = 0;
                foreach ($checkins as $chk) {
                    $totalHours += (float)$chk['hours'];
                }
        
                // Get recent order status
                $stmt = $this->pdo->prepare("SELECT status FROM orders WHERE student_id = ? ORDER BY created_at DESC LIMIT 1");
                $stmt->execute([$student_id]);
                $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
                echo json_encode([
                    "success" => true,
                    "data" => array_merge($basePayload, [
                        "total_hours" => $totalHours,
                        "total_checkins" => count($checkins),
                        "order_status" => $order ? $order['status'] : null,
                        "history" => $checkins
                    ])
                ]);
                return;
    }

    public function getMyActivities($requestData) {
        // ACTION: getMyActivities
        $isAdmin = !empty($_SESSION['admin_logged_in']);
        $sessionStudentId = trim((string)($_SESSION['student_id'] ?? $_SESSION['portfolio_student_id'] ?? ''));
        $student_id = trim((string)(!empty($requestData['student_id']) ? $requestData['student_id'] : $sessionStudentId));
        $isOwnerOrAdmin = $isAdmin || ($sessionStudentId !== '' && $sessionStudentId === $student_id);
                if ($student_id) {
                    $matchIds = [$student_id];

                    $stmtStudent = $this->pdo->prepare("SELECT student_id, cid, first_name, last_name, major, program_type, allow_other_as_elective, avatar_index FROM students WHERE TRIM(student_id) = ? AND is_deleted = 0 LIMIT 1");
                    $stmtStudent->execute([$student_id]);
                    $student = $stmtStudent->fetch(PDO::FETCH_ASSOC);

                    if ($student) {
                        $matchIds[] = trim((string)($student['student_id'] ?? ''));
                        $matchIds[] = trim((string)($student['cid'] ?? ''));

                        if (function_exists('decrypt_cid')) {
                            $matchIds[] = trim((string)decrypt_cid($student['cid'] ?? ''));
                        }
                    }

                    $matchIds = array_values(array_unique(array_filter($matchIds, function($value) {
                        return $value !== '';
                    })));
                    $placeholders = implode(',', array_fill(0, count($matchIds), '?'));

                    $stmt = $this->pdo->prepare("
                        SELECT 
                            a.*, 
                            COALESCE(MAX(e.created_at), MAX(c.checkin_time)) as checkin_time, 
                            COUNT(e.id) as has_evaluated
                        FROM checkins c 
                        JOIN activities a ON c.activity_id = a.id 
                        LEFT JOIN evaluations e ON e.activity_id = a.id AND e.student_id IN ($placeholders)
                        WHERE (c.student_id IN ($placeholders) OR c.student_cid IN ($placeholders))
                        GROUP BY a.id
                        ORDER BY checkin_time DESC
                    ");
                    $stmt->execute(array_merge($placeholders_values = array_merge($matchIds, $matchIds, $matchIds)));
                    $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

                    require_once dirname(__DIR__, 2) . '/includes/activity_summary_helpers.php';
                    $program_type = $student['program_type'] ?? '';
                    $activity_summary = analyze_student_activities($activities, $student_id, $program_type, (bool)($student['allow_other_as_elective'] ?? 0));
                    $reqs = $activity_summary['reqs'];

                    $man_acts = [];
                    $ele_acts = [];
                    $other_acts = [];
                    foreach ($activities as $act) {
                        $act_title = $act['title'] ?? $act['name'] ?? '';
                        if (is_activity_match($act_title, $reqs['mandatory_list'])) {
                            $man_acts[] = $act;
                        } elseif (is_activity_match($act_title, $reqs['elective_list'])) {
                            $ele_acts[] = $act;
                        } else {
                            $other_acts[] = $act;
                        }
                    }

                    $rawLastName = trim((string)($student['last_name'] ?? ''));
                    $displayLastName = $isOwnerOrAdmin
                        ? $rawLastName
                        : ($rawLastName !== '' ? mb_substr($rawLastName, 0, 1, 'UTF-8') . '***' : '');

                    $transcriptHistory = null;
                    if ($isOwnerOrAdmin && !empty($student['student_id'])) {
                        require_once dirname(__DIR__, 2) . '/includes/transcript_history_helper.php';
                        $transcriptHistory = transcript_history_get_student_recent($this->pdo, (string)$student['student_id'], 3);
                    }

                    echo json_encode([
                        "success" => true,
                        "data" => $activities,
                        "student_info" => [
                            "student_id" => $student['student_id'] ?? '',
                            "first_name" => $student['first_name'] ?? '',
                            "last_name" => $displayLastName,
                            "major" => normalize_student_major($student['major'] ?? ''),
                            "avatar_index" => (int)($student['avatar_index'] ?? 0),
                            "is_authenticated" => $isOwnerOrAdmin,
                            "year_level" => calculate_student_year($student['student_id'] ?? ''),
                            "start_year" => (function($id) {
                                $prefix = (int)substr($id, 0, 2);
                                if ($prefix == 68) return 2;
                                if ($prefix <= 67 && $prefix > 0) return 3;
                                return 1;
                            })($student['student_id'] ?? '')
                        ],
                        "categorized" => [
                            "mandatory" => $man_acts,
                            "elective" => $ele_acts,
                            "other" => $other_acts
                        ],
                        "summary" => $activity_summary,
                        "transcript_history" => $transcriptHistory
                    ]);
                } else {
                    echo json_encode(["success" => false, "message" => "Missing student ID"]);
                }
                return;
    }

    public function getMyEligibility($requestData) {
        $student_id = $this->resolveAuthorizedStudentId($requestData);
        if ($student_id === null || $student_id === '') {
            http_response_code($student_id === null ? 401 : 403);
            echo json_encode(["success" => false, "message" => "Unauthorized"]);
            return;
        }
        if (!$student_id) {
            echo json_encode(["success" => false, "message" => "Missing student ID"]);
            return;
        }

        require_once '../includes/activity_summary_helpers.php';
        
        try {
            // Get student info
            $stmt = $this->pdo->prepare("SELECT student_id, program_type, cid, allow_other_as_elective FROM students WHERE student_id = ? AND is_deleted = 0");
            $stmt->execute([$student_id]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$student) {
                echo json_encode(["success" => false, "message" => "Student not found"]);
                return;
            }

            // Get all checkins
            $stmtCheckins = $this->pdo->prepare("
                SELECT a.id as activity_id, a.title 
                FROM checkins c 
                JOIN activities a ON c.activity_id = a.id 
                WHERE a.is_deleted = 0 AND (c.student_id = ? OR c.student_cid = ?)
            ");
            $stmtCheckins->execute([$student['student_id'], $student['cid']]);
            $activities = $stmtCheckins->fetchAll(PDO::FETCH_ASSOC);
            
            // Remove duplicates
            $unique_acts = [];
            $seen = [];
            foreach ($activities as $act) {
                if (!in_array($act['activity_id'], $seen)) {
                    $seen[] = $act['activity_id'];
                    $unique_acts[] = $act;
                }
            }

            $analysis = analyze_student_activities($unique_acts, $student['student_id'], $student['program_type'], (bool)($student['allow_other_as_elective'] ?? 0));

            echo json_encode(["success" => true, "data" => $analysis]);
        } catch (Exception $e) {
            error_log("Error in getMyEligibility: " . $e->getMessage());
            echo json_encode(["success" => false, "message" => "Database error"]);
        }
    }

    public function getMyStats($requestData) {
        // ACTION: getMyStats
        $student_id = $this->resolveAuthorizedStudentId($requestData);
        if ($student_id === null || $student_id === '') {
            http_response_code($student_id === null ? 401 : 403);
            echo json_encode(["success" => false, "message" => "Unauthorized"]);
            return;
        }
                if ($student_id) {
                    $pointsSql = activity_points_sql_expression('a.points');
                    $stmt = $this->pdo->prepare("SELECT COUNT(*) as count, SUM(a.hours) as hours, SUM($pointsSql) as points FROM checkins c JOIN activities a ON c.activity_id = a.id WHERE c.student_id = ?");
                    $stmt->execute([$student_id]);
                    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
                    echo json_encode(["success" => true, "data" => ["count" => $stats['count'] ?? 0, "hours" => $stats['hours'] ?? 0, "points" => $stats['points'] ?? 0]]);
                } else {
                    echo json_encode(["success" => false, "message" => "Missing student ID"]);
                }
                return;
    }

    public function getMyTranscriptHistory($requestData) {
        $student_id = $this->resolveAuthorizedStudentId($requestData);
        if ($student_id === null || $student_id === '') {
            http_response_code($student_id === null ? 401 : 403);
            echo json_encode(["success" => false, "message" => "Unauthorized"]);
            return;
        }

        require_once dirname(__DIR__, 2) . '/includes/transcript_history_helper.php';
        $months = isset($requestData['months']) ? (int)$requestData['months'] : 3;
        $history = transcript_history_get_student_recent($this->pdo, $student_id, $months);

        echo json_encode([
            "success" => true,
            "data" => $history
        ], JSON_UNESCAPED_UNICODE);
    }
    public function getEligibleLuckyDrawStudents($requestData) {
        $this->requireAdmin();
        $minCount = max(1, (int)($requestData['min_count'] ?? $_POST['min_count'] ?? 1));
        $yearLevel = $requestData['year_level'] ?? $_POST['year_level'] ?? 'all';
        
        $yearCondition = "";
        $bindPrefix = null;
        $bindProgramType = null;
        
        if ($yearLevel !== 'all') {
            $current_month = (int)date('n');
            $current_year_ad = (int)date('Y');
            $current_be = $current_year_ad + 543;
            $academic_year_be = ($current_month >= 6) ? $current_be : $current_be - 1; // อิงตามปฏิทินที่เปิดเทอม 1 ในเดือนมิถุนายน (6)
            $academic_prefix = (int)substr((string)$academic_year_be, 2, 2);
            
            $yNum = (int)$yearLevel;
            if ($yNum >= 1 && $yNum <= 4) {
                $target_prefix = $academic_prefix - $yNum + 1;
                
                if ($yNum === 4) {
                    // Year 4 onwards (prefix <= target_prefix)
                    $yearCondition = " AND CAST(SUBSTRING(s.student_id, 1, 2) AS UNSIGNED) <= :prefix ";
                    $bindPrefix = $target_prefix;
                } else {
                    $bindPrefix = $target_prefix . "%";
                    $yearCondition = " AND s.student_id LIKE :prefix ";
                }
                
                if ($yearLevel === '4t') {
                    $yearCondition .= " AND s.program_type IN ('ภาคเทียบโอน', 'ภาคเทียบโอน 4 ปี', 'เทียบโอน') ";
                } else if ($yearLevel === '4') {
                    $yearCondition .= " AND s.program_type = :progType ";
                    $bindProgramType = 'ภาคปกติ';
                }
            }
        }
        
        try {
            $query = "SELECT s.student_id, s.first_name, s.last_name, s.major, s.avatar_index, COUNT(DISTINCT c.activity_id) as activity_count 
                      FROM students s 
                      JOIN checkins c ON s.student_id = c.student_id 
                      JOIN activities a ON c.activity_id = a.id
                      WHERE s.is_deleted = 0
                        AND a.is_deleted = 0
                        AND s.student_id NOT IN (SELECT student_id FROM lucky_draw_winners)
                        {$yearCondition}
                      GROUP BY s.student_id 
                      HAVING activity_count >= :minCount";
            
            $stmt = $this->pdo->prepare($query);
            $stmt->bindValue(':minCount', $minCount, PDO::PARAM_INT);
            if ($bindPrefix !== null) {
                $stmt->bindValue(':prefix', $bindPrefix, PDO::PARAM_STR);
            }
            if ($bindProgramType !== null) {
                $stmt->bindValue(':progType', $bindProgramType, PDO::PARAM_STR);
            }
            $stmt->execute();
            $students = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($students as &$st) {
                $st['major'] = normalize_student_major($st['major'] ?? '');
            }
            unset($st);
            
            echo json_encode(["success" => true, "data" => $students]);
        } catch(PDOException $e) {
            error_log($e->getMessage());
            echo json_encode(["success" => false, "message" => "Database error. Please try again."]);
        }
        return;
    }

    public function saveLuckyDrawWinners($requestData) {
        $this->requireAdmin();
        $winners = $requestData['winners'] ?? $_POST['winners'] ?? '';
        $note = $requestData['note'] ?? $_POST['note'] ?? 'สุ่มรางวัลรวม';
        if (empty($winners)) {
            echo json_encode(["success" => false, "message" => "No winners provided"]);
            return;
        }

        $winnerIds = explode(',', $winners);
        try {
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare("INSERT INTO lucky_draw_winners (student_id, note) VALUES (?, ?) ON DUPLICATE KEY UPDATE note = VALUES(note)");
            $savedCount = 0;
            foreach ($winnerIds as $id) {
                $id = trim($id);
                if (!empty($id)) {
                    $stmt->execute([$id, $note]);
                    $savedCount++;
                }
            }
            $this->pdo->commit();
            echo json_encode(["success" => true, "message" => "Saved $savedCount winners"]);
        } catch(PDOException $e) {
            $this->pdo->rollBack();
            error_log($e->getMessage());
            echo json_encode(["success" => false, "message" => "Database error. Please try again."]);
        }
        return;
    }

    public function getLuckyDrawWinners($requestData) {
        $this->requireAdmin();
        try {
            $query = "SELECT w.id, w.student_id, w.won_at, w.note, s.first_name, s.last_name, s.major, s.avatar_index 
                      FROM lucky_draw_winners w 
                      LEFT JOIN students s ON w.student_id = s.student_id 
                      ORDER BY w.won_at DESC";
            
            $stmt = $this->pdo->query($query);
            $winners = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo json_encode(["success" => true, "data" => $winners]);
        } catch(PDOException $e) {
            error_log($e->getMessage());
            echo json_encode(["success" => false, "message" => "Database error. Please try again."]);
        }
        return;
    }

    public function deleteLuckyDrawWinner($requestData) {
        $this->requireAdmin();
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "message" => "Invalid ID"]);
            return;
        }

        try {
            $stmt = $this->pdo->prepare("DELETE FROM lucky_draw_winners WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true]);
        } catch(PDOException $e) {
            error_log($e->getMessage());
            echo json_encode(["success" => false, "message" => "Database error. Please try again."]);
        }
        return;
    }

    public function clearLuckyDrawWinners($requestData) {
        $this->requireAdmin();
        try {
            $this->pdo->exec("TRUNCATE TABLE lucky_draw_winners");
            echo json_encode(["success" => true]);
        } catch(PDOException $e) {
            error_log($e->getMessage());
            echo json_encode(["success" => false, "message" => "Database error. Please try again."]);
        }
        return;
    }
}

<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

class JobController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    private function sanitizeExternalUrl(string $url): string {
        $url = trim($url);
        if ($url === '') return '';
        if (preg_match('/^[\x00-\x1F\s]*(javascript|data|vbscript):/i', $url)) {
            return '';
        }
        if (!preg_match('#^https?://#i', $url)) {
            if (strpos($url, ':') !== false) return '';
            $url = 'https://' . ltrim($url, '/');
        }
        return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    }

    private function handleLogoUpload(array $file): string {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return '';
        }
        $imgInfo = @getimagesize($file['tmp_name']);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $fileType = $finfo->file($file['tmp_name']);
        $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!$imgInfo || !isset($mimeMap[$fileType])) {
            return '';
        }
        $ext = $mimeMap[$fileType];
        $newFilename = 'company_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetDir = __DIR__ . '/../../uploads/jobs/';
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }
        if (move_uploaded_file($file['tmp_name'], $targetDir . $newFilename)) {
            return 'uploads/jobs/' . $newFilename;
        }
        return '';
    }

    /**
     * Public: Get list of active approved jobs
     */
    public function getJobList($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && !is_module_enabled('jobs', true)) {
            echo json_encode(["success" => false, "closed" => true, "message" => "ระบบประกาศงานและฝึกงานปิดให้บริการชั่วคราว"]);
            return;
        }

        $search = trim((string)($requestData['search'] ?? ''));
        $jobType = trim((string)($requestData['job_type'] ?? ''));
        $isRemote = isset($requestData['is_remote']) && $requestData['is_remote'] !== '' ? (int)$requestData['is_remote'] : null;
        $major = trim((string)($requestData['major'] ?? ''));
        $location = trim((string)($requestData['location'] ?? ''));
        $page = max(1, (int)($requestData['page'] ?? 1));
        $limit = max(1, min(50, (int)($requestData['limit'] ?? 12)));
        $offset = ($page - 1) * $limit;

        $conditions = ["j.status = 'approved'"];
        $params = [];

        // Exclude expired jobs unless requested
        $includeExpired = !empty($requestData['include_expired']);
        if (!$includeExpired) {
            $conditions[] = "(j.application_deadline IS NULL OR j.application_deadline >= CURDATE())";
        }

        $alumniOnly = !empty($requestData['alumni_only']);
        if ($alumniOnly) {
            $conditions[] = "(j.alumni_id IS NOT NULL AND j.alumni_id > 0)";
        }

        if ($search !== '') {
            $conditions[] = "(j.company_name LIKE ? OR j.title LIKE ? OR j.description LIKE ? OR j.target_majors LIKE ?)";
            $searchTerm = '%' . $search . '%';
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if ($jobType !== '') {
            $conditions[] = "j.job_type = ?";
            $params[] = $jobType;
        }

        if ($isRemote !== null) {
            $conditions[] = "j.is_remote = ?";
            $params[] = $isRemote;
        }

        if ($major !== '') {
            $conditions[] = "(j.target_majors LIKE ? OR j.target_majors LIKE '%ทุกสาขา%')";
            $params[] = '%' . $major . '%';
        }

        if ($location !== '') {
            $conditions[] = "j.work_location LIKE ?";
            $params[] = '%' . $location . '%';
        }

        $whereClause = implode(" AND ", $conditions);

        // Count total
        $countSql = "SELECT COUNT(*) FROM `jobs` j WHERE $whereClause";
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->execute($params);
        $totalItems = (int)$stmtCount->fetchColumn();

        // Query jobs with alumni information if linked
        $sql = "SELECT j.id, j.company_name, j.company_logo, j.title, j.job_type, j.work_location, 
                       j.is_remote, j.salary_display, j.positions_available, j.target_majors, 
                       j.description, j.application_deadline, j.apply_url, j.contact_email, 
                       j.contact_phone, j.alumni_id, j.views_count, j.created_at,
                       a.first_name AS alumni_first_name, a.last_name AS alumni_last_name, 
                       a.nickname AS alumni_nickname, a.major AS alumni_major, a.grad_year AS alumni_grad_year
                FROM `jobs` j
                LEFT JOIN alumni a ON j.alumni_id = a.id
                WHERE $whereClause 
                ORDER BY j.created_at DESC 
                LIMIT $limit OFFSET $offset";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Calculate days left for each job
        $today = new DateTime();
        foreach ($jobs as &$j) {
            if ($j['application_deadline']) {
                $deadline = new DateTime($j['application_deadline']);
                $diff = $today->diff($deadline);
                $days = (int)$diff->format("%r%a");
                $j['days_left'] = $days;
                $j['is_expired'] = ($days < 0);
            } else {
                $j['days_left'] = null;
                $j['is_expired'] = false;
            }
        }
        unset($j);

        echo json_encode([
            "success" => true,
            "jobs" => $jobs,
            "pagination" => [
                "page" => $page,
                "limit" => $limit,
                "total" => $totalItems,
                "total_pages" => ceil($totalItems / $limit)
            ]
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Public: Get single job posting detail and increment view count
     */
    public function getJobDetail($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && !is_module_enabled('jobs', true)) {
            echo json_encode(["success" => false, "closed" => true, "message" => "ระบบประกาศงานและฝึกงานปิดให้บริการชั่วคราว"]);
            return;
        }

        $id = (int)($requestData['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสประกาศงาน"]);
            return;
        }

        // Increment views
        $this->pdo->prepare("UPDATE `jobs` SET views_count = views_count + 1 WHERE id = ?")->execute([$id]);

        $stmt = $this->pdo->prepare("SELECT * FROM `jobs` WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);
        $job = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$job) {
            echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลประกาศงานนี้"]);
            return;
        }

        // Fetch alumni details if linked
        $alumniInfo = null;
        if (!empty($job['alumni_id'])) {
            $stmtAlumni = $this->pdo->prepare("SELECT first_name, last_name, nickname, major, grad_year, position, company FROM alumni WHERE id = ? LIMIT 1");
            $stmtAlumni->execute([$job['alumni_id']]);
            $alumniInfo = $stmtAlumni->fetch(PDO::FETCH_ASSOC);
        }

        echo json_encode([
            "success" => true,
            "job" => $job,
            "alumni_info" => $alumniInfo
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Public: Get stats of jobs
     */
    public function getJobStats($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && !is_module_enabled('jobs', true)) {
            echo json_encode(["success" => false, "closed" => true, "message" => "ระบบประกาศงานและฝึกงานปิดให้บริการชั่วคราว"]);
            return;
        }

        // Active total jobs
        $totalJobs = (int)$this->pdo->query("SELECT COUNT(*) FROM `jobs` WHERE status = 'approved' AND (application_deadline IS NULL OR application_deadline >= CURDATE())")->fetchColumn();
        
        // Internship vacancies
        $totalInternships = (int)$this->pdo->query("SELECT COUNT(*) FROM `jobs` WHERE status = 'approved' AND job_type = 'internship' AND (application_deadline IS NULL OR application_deadline >= CURDATE())")->fetchColumn();

        // Fulltime vacancies
        $totalFulltime = (int)$this->pdo->query("SELECT COUNT(*) FROM `jobs` WHERE status = 'approved' AND job_type = 'fulltime' AND (application_deadline IS NULL OR application_deadline >= CURDATE())")->fetchColumn();

        // Total hiring companies
        $totalCompanies = (int)$this->pdo->query("SELECT COUNT(DISTINCT company_name) FROM `jobs` WHERE status = 'approved' AND (application_deadline IS NULL OR application_deadline >= CURDATE())")->fetchColumn();

        // Total Remote / WFH jobs
        $totalRemote = (int)$this->pdo->query("SELECT COUNT(*) FROM `jobs` WHERE status = 'approved' AND is_remote = 1 AND (application_deadline IS NULL OR application_deadline >= CURDATE())")->fetchColumn();

        // Total Alumni jobs
        $totalAlumniJobs = (int)$this->pdo->query("SELECT COUNT(*) FROM `jobs` WHERE status = 'approved' AND alumni_id IS NOT NULL AND alumni_id > 0 AND (application_deadline IS NULL OR application_deadline >= CURDATE())")->fetchColumn();

        // Distinct majors for filtering
        $majors = ['วิทยาการคอมพิวเตอร์', 'เทคโนโลยีสารสนเทศ', 'นวัตกรรมดิจิทัล', 'วิศวกรรมซอฟต์แวร์', 'วิศวกรรมคอมพิวเตอร์'];

        echo json_encode([
            "success" => true,
            "stats" => [
                "total_jobs" => $totalJobs,
                "total_internships" => $totalInternships,
                "total_fulltime" => $totalFulltime,
                "total_companies" => $totalCompanies,
                "total_remote" => $totalRemote,
                "total_alumni_jobs" => $totalAlumniJobs
            ],
            "majors" => $majors
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Public & Company: Submit new job posting
     */
    public function submitJobPosting($requestData) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        $employerId = (!empty($_SESSION['employer_logged_in']) && !empty($_SESSION['employer_id'])) ? (int)$_SESSION['employer_id'] : 0;
        $alumniId = !empty($_SESSION['alumni_id']) ? (int)$_SESSION['alumni_id'] : null;

        // If alumni authenticated via OTP/ThaID/password in this session, derive verified alumni_id server-side
        if (empty($alumniId) && !empty($_SESSION['alumni_verified_student']) && is_array($_SESSION['alumni_verified_student'])) {
            $nowTs = time();
            foreach ($_SESSION['alumni_verified_student'] as $verifiedSid => $expTs) {
                if ((int)$expTs > $nowTs) {
                    $stmtAlm = $this->pdo->prepare("SELECT id FROM alumni WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
                    $stmtAlm->execute([(string)$verifiedSid]);
                    $foundAlmId = (int)$stmtAlm->fetchColumn();
                    if ($foundAlmId > 0) {
                        $alumniId = $foundAlmId;
                        break;
                    }
                }
            }
        }

        // Security Check: Must be logged in as authenticated Employer, Alumni, or Admin
        if (!$isAdmin && $employerId <= 0 && empty($alumniId)) {
            http_response_code(401);
            echo json_encode([
                "success" => false,
                "require_auth" => true,
                "message" => "กรุณาเข้าสู่ระบบหรือลงทะเบียนสถานประกอบการก่อนทำการฝากประกาศงาน"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (!$isAdmin && function_exists('is_module_enabled') && (!is_module_enabled('jobs', true) || !is_module_enabled('jobs_post', true))) {
            echo json_encode(["success" => false, "message" => "ระบบปิดรับฝากประกาศงานชั่วคราวตามการตั้งค่าของผู้ดูแลระบบ"]);
            return;
        }

        $companyName = trim((string)($requestData['company_name'] ?? ''));
        $title = trim((string)($requestData['title'] ?? ''));
        $jobType = trim((string)($requestData['job_type'] ?? 'fulltime'));
        $description = trim((string)($requestData['description'] ?? ''));

        if ($companyName === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อบริษัท / หน่วยงาน"]);
            return;
        }

        if ($title === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อตำแหน่งงาน"]);
            return;
        }

        if ($description === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุรายละเอียดงานและหน้าที่ความรับผิดชอบ"]);
            return;
        }

        $workLocation = trim((string)($requestData['work_location'] ?? ''));
        $isRemote = !empty($requestData['is_remote']) ? 1 : 0;
        $salaryDisplay = trim((string)($requestData['salary_display'] ?? ''));
        $positionsAvailable = max(1, (int)($requestData['positions_available'] ?? 1));
        $targetMajors = trim((string)($requestData['target_majors'] ?? 'ทุกสาขาวิชา'));
        $qualifications = trim((string)($requestData['qualifications'] ?? ''));
        $benefits = trim((string)($requestData['benefits'] ?? ''));
        $applicationDeadline = !empty($requestData['application_deadline']) ? trim((string)$requestData['application_deadline']) : null;
        $contactName = trim((string)($requestData['contact_name'] ?? ''));
        $contactEmail = trim((string)($requestData['contact_email'] ?? ''));
        $contactPhone = trim((string)($requestData['contact_phone'] ?? ''));
        $applyUrl = $this->sanitizeExternalUrl((string)($requestData['apply_url'] ?? ''));

        // Company Logo Handle
        $companyLogo = '';
        if (isset($_FILES['company_logo'])) {
            $companyLogo = $this->handleLogoUpload($_FILES['company_logo']);
        }

        if ($companyLogo === '') {
            $rawLogo = trim((string)($requestData['company_logo'] ?? ''));
            if (preg_match('#^uploads/jobs/[A-Za-z0-9._-]+$#', $rawLogo)) {
                $companyLogo = $rawLogo;
            } else {
                $companyLogo = $this->sanitizeExternalUrl($rawLogo);
            }
            if ($companyLogo === '') {
                $companyLogo = 'https://ui-avatars.com/api/?name=' . urlencode(mb_substr($companyName, 0, 4)) . '&background=ea580c&color=fff&size=128';
            }
        }

        // Non-admin submissions enter moderation queue ('pending') to prevent unmoderated phishing/XSS
        $status = $isAdmin ? 'approved' : 'pending';

        $stmt = $this->pdo->prepare("INSERT INTO `jobs` 
            (`company_name`, `company_logo`, `title`, `job_type`, `work_location`, `is_remote`, 
             `salary_display`, `positions_available`, `target_majors`, `description`, 
             `qualifications`, `benefits`, `application_deadline`, `contact_name`, 
             `contact_email`, `contact_phone`, `apply_url`, `alumni_id`, `employer_id`, `status`, `views_count`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");

        $stmt->execute([
            $companyName, $companyLogo, $title, $jobType, $workLocation, $isRemote,
            $salaryDisplay, $positionsAvailable, $targetMajors, $description,
            $qualifications, $benefits, $applicationDeadline, $contactName,
            $contactEmail, $contactPhone, $applyUrl, $alumniId, ($employerId > 0 ? $employerId : null), $status
        ]);

        $newId = (int)$this->pdo->lastInsertId();

        // Instant Notification via LINE Alert to Admin
        if (file_exists(__DIR__ . '/../../config/line_notify.php')) {
            try {
                require_once __DIR__ . '/../../config/line_notify.php';
                if (function_exists('sendLineAlert')) {
                    $jobTypeLabels = [
                        'internship' => 'นักศึกษาฝึกงาน (Internship)',
                        'fulltime' => 'งานประจำ (Full-time)',
                        'parttime' => 'พาร์ทไทม์ (Part-time)',
                        'freelance' => 'ฟรีแลนซ์/สัญญาจ้าง (Contract)'
                    ];
                    $typeStr = $jobTypeLabels[$jobType] ?? $jobType;
                    $jobMsg = "📢 [DIGIT Career Hub] มีการฝากประกาศงานใหม่!\n\n"
                        . "• ตำแหน่ง: " . $title . "\n"
                        . "• บริษัท: " . $companyName . "\n"
                        . "• ประเภท: " . $typeStr . "\n"
                        . "• สถานที่: " . ($workLocation ?: 'ไม่ระบุ') . ($isRemote ? ' (WFH/Remote)' : '') . "\n"
                        . "• ค่าตอบแทน: " . ($salaryDisplay ?: 'ตามตกลง') . "\n"
                        . "• ผู้ติดต่อ: " . ($contactName ?: '-') . " (" . ($contactPhone ?: '-') . ")\n"
                        . "• เวลา: " . date('d/m/Y H:i:s');
                    sendLineAlert($jobMsg);
                }
            } catch (\Throwable $t) {
                error_log("LINE Notify Job Posting Error: " . $t->getMessage());
            }
        }

        echo json_encode([
            "success" => true,
            "message" => "ลงประกาศรับสมัครงานสำเร็จแล้ว ประกาศของท่านถูกเผยแพร่สู่บอร์ดเรียบร้อยครับ",
            "job_id" => $newId
        ], JSON_UNESCAPED_UNICODE);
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

    /**
     * Admin: Get all jobs with filters and status
     */
    public function adminGetJobList($requestData) {
        $this->requireAdmin();
        $status = trim((string)($requestData['status'] ?? 'all'));
        $search = trim((string)($requestData['search'] ?? ''));
        $jobType = trim((string)($requestData['job_type'] ?? ''));
        $page = max(1, (int)($requestData['page'] ?? 1));
        $limit = max(1, min(100, (int)($requestData['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $conditions = ["1=1"];
        $params = [];

        if ($status !== '' && $status !== 'all') {
            $conditions[] = "status = ?";
            $params[] = $status;
        }

        if ($jobType !== '') {
            $conditions[] = "job_type = ?";
            $params[] = $jobType;
        }

        if ($search !== '') {
            $conditions[] = "(company_name LIKE ? OR title LIKE ? OR contact_email LIKE ?)";
            $st = '%' . $search . '%';
            $params[] = $st;
            $params[] = $st;
            $params[] = $st;
        }

        $whereClause = implode(" AND ", $conditions);

        // Count total
        $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM `jobs` WHERE $whereClause");
        $stmtCount->execute($params);
        $totalItems = (int)$stmtCount->fetchColumn();

        // Fetch
        $stmt = $this->pdo->prepare("SELECT * FROM `jobs` WHERE $whereClause ORDER BY id DESC LIMIT $limit OFFSET $offset");
        $stmt->execute($params);
        $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "success" => true,
            "jobs" => $jobs,
            "pagination" => [
                "page" => $page,
                "limit" => $limit,
                "total" => $totalItems,
                "total_pages" => ceil($totalItems / $limit)
            ]
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Admin: Toggle or change job status (approved, pending, closed, rejected)
     */
    public function adminToggleJobStatus($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        $status = trim((string)($requestData['status'] ?? ''));

        $allowedStatuses = ['approved', 'pending', 'closed', 'rejected'];
        if ($id <= 0 || !in_array($status, $allowedStatuses, true)) {
            echo json_encode(["success" => false, "message" => "ข้อมูลไม่ถูกต้อง"]);
            return;
        }

        $stmt = $this->pdo->prepare("UPDATE `jobs` SET status = ? WHERE id = ?");
        $stmt->execute([$status, $id]);

        echo json_encode([
            "success" => true,
            "message" => "อัปเดตสถานะประกาศงานเรียบร้อยแล้ว"
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Admin: Save or Update Job Posting
     */
    public function adminSaveJob($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        $companyName = trim((string)($requestData['company_name'] ?? ''));
        $title = trim((string)($requestData['title'] ?? ''));
        $jobType = trim((string)($requestData['job_type'] ?? 'fulltime'));
        $description = trim((string)($requestData['description'] ?? ''));

        if ($companyName === '' || $title === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อบริษัทและตำแหน่งงาน"]);
            return;
        }

        $workLocation = trim((string)($requestData['work_location'] ?? ''));
        $isRemote = !empty($requestData['is_remote']) ? 1 : 0;
        $salaryDisplay = trim((string)($requestData['salary_display'] ?? ''));
        $positionsAvailable = max(1, (int)($requestData['positions_available'] ?? 1));
        $targetMajors = trim((string)($requestData['target_majors'] ?? 'ทุกสาขาวิชา'));
        $qualifications = trim((string)($requestData['qualifications'] ?? ''));
        $benefits = trim((string)($requestData['benefits'] ?? ''));
        $applicationDeadline = !empty($requestData['application_deadline']) ? trim((string)$requestData['application_deadline']) : null;
        $contactName = trim((string)($requestData['contact_name'] ?? ''));
        $contactEmail = trim((string)($requestData['contact_email'] ?? ''));
        $contactPhone = trim((string)($requestData['contact_phone'] ?? ''));
        $applyUrl = $this->sanitizeExternalUrl((string)($requestData['apply_url'] ?? ''));
        $status = trim((string)($requestData['status'] ?? 'approved'));

        if ($id > 0) {
            // Update
            $stmt = $this->pdo->prepare("UPDATE `jobs` SET 
                company_name = ?, title = ?, job_type = ?, work_location = ?, is_remote = ?,
                salary_display = ?, positions_available = ?, target_majors = ?, description = ?,
                qualifications = ?, benefits = ?, application_deadline = ?, contact_name = ?,
                contact_email = ?, contact_phone = ?, apply_url = ?, status = ?
                WHERE id = ?");
            $stmt->execute([
                $companyName, $title, $jobType, $workLocation, $isRemote,
                $salaryDisplay, $positionsAvailable, $targetMajors, $description,
                $qualifications, $benefits, $applicationDeadline, $contactName,
                $contactEmail, $contactPhone, $applyUrl, $status, $id
            ]);
            echo json_encode(["success" => true, "message" => "อัปเดตข้อมูลตำแหน่งงานเรียบร้อยแล้ว"]);
        } else {
            // Insert
            $companyLogo = 'https://ui-avatars.com/api/?name=' . urlencode(mb_substr($companyName, 0, 4)) . '&background=ea580c&color=fff&size=128';
            $stmt = $this->pdo->prepare("INSERT INTO `jobs` 
                (`company_name`, `company_logo`, `title`, `job_type`, `work_location`, `is_remote`,
                 `salary_display`, `positions_available`, `target_majors`, `description`,
                 `qualifications`, `benefits`, `application_deadline`, `contact_name`,
                 `contact_email`, `contact_phone`, `apply_url`, `status`, `views_count`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
            $stmt->execute([
                $companyName, $companyLogo, $title, $jobType, $workLocation, $isRemote,
                $salaryDisplay, $positionsAvailable, $targetMajors, $description,
                $qualifications, $benefits, $applicationDeadline, $contactName,
                $contactEmail, $contactPhone, $applyUrl, $status
            ]);
            echo json_encode(["success" => true, "message" => "เพิ่มประกาศรับสมัครงานใหม่เรียบร้อยแล้ว"]);
        }
    }

    /**
     * Admin: Delete job posting
     */
    public function adminDeleteJob($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสประกาศงาน"]);
            return;
        }

        $stmt = $this->pdo->prepare("DELETE FROM `jobs` WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(["success" => true, "message" => "ลบประกาศรับสมัครงานเรียบร้อยแล้ว"]);
    }

    /**
     * Employer: Register a new employer/company account
     */
    public function registerEmployer($requestData) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        // Anti-Bot Honeypot Protection
        if (!empty($requestData['website_url'])) {
            echo json_encode(["success" => false, "message" => "ตรวจพบพฤติกรรมอัตโนมัติที่ไม่อนุญาต"], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Human Verification (CAPTCHA)
        $captchaInput = trim((string)($requestData['captcha'] ?? ''));
        $expectedCaptcha = $_SESSION['captcha_answer'] ?? ($_SESSION['captcha_sum'] ?? null);
        if ($expectedCaptcha === null || $captchaInput === '' || (int)$captchaInput !== (int)$expectedCaptcha) {
            echo json_encode(["success" => false, "message" => "รหัสยืนยันความเป็นมนุษย์ (CAPTCHA) ไม่ถูกต้อง กรุณาคำนวณผลลัพธ์ในภาพใหม่อีกครั้ง"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $companyName = trim((string)($requestData['company_name'] ?? ''));
        $businessType = trim((string)($requestData['business_type'] ?? ''));
        $contactName = trim((string)($requestData['contact_name'] ?? ''));
        $contactPosition = trim((string)($requestData['contact_position'] ?? ''));
        $email = strtolower(trim((string)($requestData['email'] ?? '')));
        $password = (string)($requestData['password'] ?? '');
        $confirmPassword = (string)($requestData['confirm_password'] ?? '');
        $phone = trim((string)($requestData['phone'] ?? ''));
        $address = trim((string)($requestData['address'] ?? ''));
        $province = trim((string)($requestData['province'] ?? ''));
        $website = trim((string)($requestData['website'] ?? ''));

        if ($companyName === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อสถานประกอบการ / บริษัท"], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ($contactName === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อ-นามสกุลผู้ติดต่อ"], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(["success" => false, "message" => "กรุณาระบุอีเมลที่ถูกต้อง"], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ($phone === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุเบอร์โทรศัพท์ติดต่อ"], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (mb_strlen($password) < 6) {
            echo json_encode(["success" => false, "message" => "รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร"], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ($confirmPassword !== '' && $password !== $confirmPassword) {
            echo json_encode(["success" => false, "message" => "รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน"], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Check if email already registered
        $stmt = $this->pdo->prepare("SELECT id FROM employers WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(["success" => false, "message" => "อีเมลนี้ลงทะเบียนในระบบแล้ว กรุณาเข้าสู่ระบบ"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $companyLogo = 'https://ui-avatars.com/api/?name=' . urlencode(mb_substr($companyName, 0, 4)) . '&background=f15927&color=fff&size=128';

        $stmt = $this->pdo->prepare("INSERT INTO `employers` 
            (`company_name`, `business_type`, `contact_name`, `contact_position`, `email`, `password_hash`, `phone`, `address`, `province`, `website`, `company_logo`, `status`) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
        $stmt->execute([
            $companyName, $businessType, $contactName, $contactPosition, $email, $passwordHash, $phone, $address, $province, $website, $companyLogo
        ]);
        $newId = (int)$this->pdo->lastInsertId();

        // Instant Notification via LINE Alert to Admin
        if (file_exists(__DIR__ . '/../../config/line_notify.php')) {
            try {
                require_once __DIR__ . '/../../config/line_notify.php';
                if (function_exists('sendLineAlert')) {
                    $alertMsg = "🏢 [DIGIT Career Hub] มีสถานประกอบการใหม่ลงทะเบียนในระบบ!\n\n"
                        . "• บริษัท: " . $companyName . "\n"
                        . "• ประเภทธุรกิจ: " . ($businessType ?: 'ไม่ระบุ') . "\n"
                        . "• ผู้ติดต่อ: " . $contactName . ($contactPosition ? " ({$contactPosition})" : "") . "\n"
                        . "• โทรศัพท์: " . $phone . "\n"
                        . "• อีเมล: " . $email . "\n"
                        . "• จังหวัด: " . ($province ?: 'ไม่ระบุ') . "\n"
                        . "• เว็บไซต์: " . ($website ?: '-') . "\n"
                        . "• เวลา: " . date('d/m/Y H:i:s') . "\n\n"
                        . "ตรวจสอบและจัดการได้ที่ระบบจัดการหลังบ้าน";
                    sendLineAlert($alertMsg);
                }
            } catch (\Throwable $t) {
                error_log("LINE Notify Employer Register Error: " . $t->getMessage());
            }
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['employer_logged_in'] = true;
        $_SESSION['employer_id'] = $newId;
        $_SESSION['employer_company_name'] = $companyName;
        $_SESSION['employer_contact_name'] = $contactName;
        $_SESSION['employer_email'] = $email;
        $_SESSION['employer_phone'] = $phone;
        unset($_SESSION['captcha_answer'], $_SESSION['captcha_sum']);

        echo json_encode([
            "success" => true,
            "message" => "สมัครสมาชิกสถานประกอบการเรียบร้อยแล้ว ยินดีต้อนรับสู่ระบบ",
            "employer" => [
                "id" => $newId,
                "company_name" => $companyName,
                "contact_name" => $contactName,
                "email" => $email,
                "phone" => $phone
            ]
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Employer: Login with email and password
     */
    public function loginEmployer($requestData) {
        $email = strtolower(trim((string)($requestData['email'] ?? '')));
        $password = (string)($requestData['password'] ?? '');

        if ($email === '' || $password === '') {
            echo json_encode(["success" => false, "message" => "กรุณากรอกอีเมลและรหัสผ่าน"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $rlIpKey = $ip . '|employer_login';
        $rlUserKey = $ip . '|employer_login|' . $email;
        if (function_exists('check_login_rate_limit')) {
            if (!check_login_rate_limit($rlIpKey) || !check_login_rate_limit($rlUserKey)) {
                if (function_exists('record_security_event')) {
                    record_security_event('EMPLOYER LOGIN LOCKED', "ล็อกอินสถานประกอบการผิดหลายครั้ง (อีเมล: {$email})", 'medium', 'LOCKED 429');
                }
                http_response_code(429);
                echo json_encode(["success" => false, "message" => "คุณพยายามเข้าสู่ระบบผิดพลาดหลายครั้งเกินไป กรุณารอ 3 นาทีแล้วลองใหม่"], JSON_UNESCAPED_UNICODE);
                return;
            }
        }

        $stmt = $this->pdo->prepare("SELECT * FROM employers WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $employer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$employer || !password_verify($password, $employer['password_hash'])) {
            $fails = 0;
            if (function_exists('record_failed_login')) {
                $fails = (int)record_failed_login($rlIpKey);
                record_failed_login($rlUserKey);
            }
            if ($fails >= (defined('LOGIN_MAX_FAILED_ATTEMPTS') ? LOGIN_MAX_FAILED_ATTEMPTS : 5) && function_exists('auto_ban_attacking_ip')) {
                auto_ban_attacking_ip("สุ่มรหัสผ่านบัญชีสถานประกอบการผิด {$fails} ครั้งติดกัน (อีเมล: {$email})", 60, true);
            }
            echo json_encode(["success" => false, "message" => "อีเมลหรือรหัสผ่านไม่ถูกต้อง"], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($employer['status'] === 'suspended') {
            echo json_encode(["success" => false, "message" => "บัญชีสถานประกอบการนี้ถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ"], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (function_exists('reset_login_attempts')) {
            reset_login_attempts($rlIpKey);
            reset_login_attempts($rlUserKey);
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        @session_regenerate_id(true);
        $_SESSION['employer_logged_in'] = true;
        $_SESSION['employer_id'] = (int)$employer['id'];
        $_SESSION['employer_company_name'] = $employer['company_name'];
        $_SESSION['employer_contact_name'] = $employer['contact_name'];
        $_SESSION['employer_email'] = $employer['email'];
        $_SESSION['employer_phone'] = $employer['phone'];

        echo json_encode([
            "success" => true,
            "message" => "เข้าสู่ระบบสำเร็จ ยินดีต้อนรับ " . $employer['company_name'],
            "employer" => [
                "id" => (int)$employer['id'],
                "company_name" => $employer['company_name'],
                "contact_name" => $employer['contact_name'],
                "email" => $employer['email'],
                "phone" => $employer['phone'],
                "website" => $employer['website'] ?? '',
                "province" => $employer['province'] ?? ''
            ]
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Employer: Logout
     */
    public function logoutEmployer($requestData) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        unset(
            $_SESSION['employer_logged_in'],
            $_SESSION['employer_id'],
            $_SESSION['employer_company_name'],
            $_SESSION['employer_contact_name'],
            $_SESSION['employer_email'],
            $_SESSION['employer_phone']
        );
        echo json_encode(["success" => true, "message" => "ออกจากระบบสถานประกอบการเรียบร้อยแล้ว"], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Employer: Get current logged-in employer session and details
     */
    public function getEmployerSession($requestData) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $employerId = (int)($_SESSION['employer_id'] ?? 0);
        $isLoggedIn = (!empty($_SESSION['employer_logged_in']) && $employerId > 0);

        if (!$isLoggedIn) {
            echo json_encode([
                "success" => true,
                "logged_in" => false
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT id, company_name, business_type, contact_name, contact_position, email, phone, address, province, website, company_logo, status FROM employers WHERE id = ? LIMIT 1");
        $stmt->execute([$employerId]);
        $employer = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$employer || $employer['status'] === 'suspended') {
            unset(
                $_SESSION['employer_logged_in'],
                $_SESSION['employer_id'],
                $_SESSION['employer_company_name'],
                $_SESSION['employer_contact_name'],
                $_SESSION['employer_email'],
                $_SESSION['employer_phone']
            );
            echo json_encode([
                "success" => true,
                "logged_in" => false,
                "message" => "บัญชีหมดอายุหรือไม่พบข้อมูล"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode([
            "success" => true,
            "logged_in" => true,
            "employer" => $employer
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Employer: Get jobs posted by the currently logged-in employer
     */
    public function getMyJobs($requestData) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $employerId = (int)($_SESSION['employer_id'] ?? 0);
        if ($employerId <= 0) {
            echo json_encode(["success" => false, "message" => "กรุณาเข้าสู่ระบบสถานประกอบการก่อน"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT id, company_name, company_logo, title, job_type, work_location, is_remote, salary_display, positions_available, target_majors, status, views_count, created_at, application_deadline, apply_url, contact_name, contact_email, contact_phone FROM jobs WHERE employer_id = ? ORDER BY id DESC");
        $stmt->execute([$employerId]);
        $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            "success" => true,
            "jobs" => $jobs
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Employer: Toggle job status (approved <-> closed)
     */
    public function toggleMyJobStatus($requestData) {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $employerId = (int)($_SESSION['employer_id'] ?? 0);
        if ($employerId <= 0) {
            echo json_encode(["success" => false, "message" => "กรุณาเข้าสู่ระบบสถานประกอบการก่อน"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $id = (int)($requestData['id'] ?? 0);
        $targetStatus = trim((string)($requestData['status'] ?? ''));

        if ($id <= 0 || !in_array($targetStatus, ['approved', 'closed', 'pending'])) {
            echo json_encode(["success" => false, "message" => "ข้อมูลไม่ถูกต้อง"], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Verify ownership
        $stmt = $this->pdo->prepare("SELECT id, status FROM jobs WHERE id = ? AND employer_id = ? LIMIT 1");
        $stmt->execute([$id, $employerId]);
        $job = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$job) {
            echo json_encode(["success" => false, "message" => "ไม่พบประกาศงานนี้หรือท่านไม่มีสิทธิ์แก้ไข"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $stmt = $this->pdo->prepare("UPDATE jobs SET status = ?, updated_at = NOW() WHERE id = ? AND employer_id = ?");
        $stmt->execute([$targetStatus, $id, $employerId]);

        $statusText = ($targetStatus === 'approved') ? 'เปิดรับสมัคร' : (($targetStatus === 'closed') ? 'ปิดรับสมัครแล้ว' : 'รอตรวจสอบ');

        echo json_encode([
            "success" => true,
            "message" => "เปลี่ยนสถานะประกาศงานเป็น '{$statusText}' เรียบร้อยแล้ว",
            "status" => $targetStatus
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Admin: Get all registered employers with search, status filter, and jobs count
     */
    public function adminGetEmployerList($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin) {
            echo json_encode(["success" => false, "message" => "ไม่มีสิทธิ์เข้าถึงส่วนนี้"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $search = trim((string)($requestData['search'] ?? ''));
        $status = trim((string)($requestData['status'] ?? 'all'));
        $page = max(1, (int)($requestData['page'] ?? 1));
        $limit = max(1, min(100, (int)($requestData['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $conditions = ["1=1"];
        $params = [];

        if ($status !== '' && $status !== 'all') {
            $conditions[] = "e.status = ?";
            $params[] = $status;
        }

        if ($search !== '') {
            $conditions[] = "(e.company_name LIKE ? OR e.contact_name LIKE ? OR e.email LIKE ? OR e.phone LIKE ? OR e.province LIKE ? OR e.business_type LIKE ?)";
            $wild = '%' . $search . '%';
            $params[] = $wild;
            $params[] = $wild;
            $params[] = $wild;
            $params[] = $wild;
            $params[] = $wild;
            $params[] = $wild;
        }

        $whereClause = implode(" AND ", $conditions);

        // Count Total
        $countSql = "SELECT COUNT(*) FROM employers e WHERE {$whereClause}";
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->execute($params);
        $totalItems = (int)$stmtCount->fetchColumn();

        // Get Employers with Jobs Count
        $sql = "SELECT e.id, e.company_name, e.business_type, e.contact_name, e.contact_position, 
                       e.email, e.phone, e.province, e.website, e.company_logo, e.status, 
                       e.created_at, e.updated_at,
                       COUNT(j.id) as jobs_count
                FROM employers e
                LEFT JOIN jobs j ON e.id = j.employer_id
                WHERE {$whereClause}
                GROUP BY e.id
                ORDER BY e.id DESC
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $employers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Overall stats
        $stmtStats = $this->pdo->query("SELECT 
            COUNT(*) as total_employers,
            COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) as active_employers,
            COALESCE(SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END), 0) as suspended_employers
            FROM employers");
        $stats = $stmtStats->fetch(PDO::FETCH_ASSOC) ?: [
            'total_employers' => 0,
            'active_employers' => 0,
            'suspended_employers' => 0
        ];

        echo json_encode([
            "success" => true,
            "employers" => $employers,
            "pagination" => [
                "page" => $page,
                "limit" => $limit,
                "total_items" => $totalItems,
                "total_pages" => ceil($totalItems / $limit)
            ],
            "stats" => $stats
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Admin: Toggle employer status (active <-> suspended)
     */
    public function adminToggleEmployerStatus($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin) {
            echo json_encode(["success" => false, "message" => "ไม่มีสิทธิ์เข้าถึงส่วนนี้"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $id = (int)($requestData['id'] ?? 0);
        $newStatus = trim((string)($requestData['status'] ?? ''));

        if ($id <= 0 || !in_array($newStatus, ['active', 'suspended', 'pending'])) {
            echo json_encode(["success" => false, "message" => "ข้อมูลไม่ถูกต้อง"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $stmt = $this->pdo->prepare("UPDATE employers SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$newStatus, $id]);

        $statusText = ($newStatus === 'active') ? 'เปิดใช้งานปกติ' : 'ระงับการใช้งาน';

        echo json_encode([
            "success" => true,
            "message" => "เปลี่ยนสถานะสถานประกอบการเป็น '{$statusText}' เรียบร้อยแล้ว",
            "status" => $newStatus
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Admin: Delete employer account
     */
    public function adminDeleteEmployer($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin) {
            echo json_encode(["success" => false, "message" => "ไม่มีสิทธิ์เข้าถึงส่วนนี้"], JSON_UNESCAPED_UNICODE);
            return;
        }

        $id = (int)($requestData['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสสถานประกอบการ"], JSON_UNESCAPED_UNICODE);
            return;
        }

        // Unlink jobs linked to this employer
        $this->pdo->prepare("UPDATE jobs SET employer_id = NULL WHERE employer_id = ?")->execute([$id]);

        // Delete employer record
        $stmt = $this->pdo->prepare("DELETE FROM employers WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(["success" => true, "message" => "ลบข้อมูลสถานประกอบการเรียบร้อยแล้ว"], JSON_UNESCAPED_UNICODE);
    }

    // =========================================================================
    // Internship Host Organizations Delegation (Fallback Bridge)
    // =========================================================================
    public function getInternshipPlaces($requestData) {
        require_once __DIR__ . '/InternshipController.php';
        $ctrl = new InternshipController($this->pdo);
        return $ctrl->getInternshipPlaces($requestData);
    }

    public function getInternships($requestData) {
        return $this->getInternshipPlaces($requestData);
    }

    public function getInternshipStats($requestData) {
        require_once __DIR__ . '/InternshipController.php';
        $ctrl = new InternshipController($this->pdo);
        return $ctrl->getInternshipStats($requestData);
    }

    public function adminGetInternshipPlaces($requestData) {
        require_once __DIR__ . '/InternshipController.php';
        $ctrl = new InternshipController($this->pdo);
        return $ctrl->adminGetInternshipPlaces($requestData);
    }

    public function adminGetInternships($requestData) {
        return $this->adminGetInternshipPlaces($requestData);
    }

    public function adminSaveInternshipPlace($requestData) {
        require_once __DIR__ . '/InternshipController.php';
        $ctrl = new InternshipController($this->pdo);
        return $ctrl->adminSaveInternshipPlace($requestData);
    }

    public function adminSaveInternship($requestData) {
        return $this->adminSaveInternshipPlace($requestData);
    }

    public function adminDeleteInternshipPlace($requestData) {
        require_once __DIR__ . '/InternshipController.php';
        $ctrl = new InternshipController($this->pdo);
        return $ctrl->adminDeleteInternshipPlace($requestData);
    }

    public function adminDeleteInternship($requestData) {
        return $this->adminDeleteInternshipPlace($requestData);
    }

    public function adminImportInternshipPlaces($requestData) {
        require_once __DIR__ . '/InternshipController.php';
        $ctrl = new InternshipController($this->pdo);
        return $ctrl->adminImportInternshipPlaces($requestData);
    }

    public function adminImportInternships($requestData) {
        return $this->adminImportInternshipPlaces($requestData);
    }
}

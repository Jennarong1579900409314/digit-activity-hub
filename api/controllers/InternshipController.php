<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * ============================================================================
 * InternshipController.php
 * Handles Internship & Cooperative Education Host Organizations
 * Faculty of Digital Technology, Chiang Rai Rajabhat University
 * ============================================================================
 */

class InternshipController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->ensureTableExists();
    }

    /**
     * Auto-migrate / Self-healing: Ensure internship_places table exists
     */
    private function ensureTableExists() {
        try {
            $check = $this->pdo->query("SHOW TABLES LIKE 'internship_places'")->fetchColumn();
            if (!$check) {
                $sql = "CREATE TABLE IF NOT EXISTS `internship_places` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `academic_year` VARCHAR(10) NOT NULL COMMENT 'ปีการศึกษา เช่น 2566, 2567, 2568',
                    `semester` VARCHAR(50) NOT NULL DEFAULT 'ภาคเรียนที่ 1' COMMENT 'ภาคเรียน เช่น ภาคเรียนที่ 1, ภาคเรียนที่ 2, ภาคฤดูร้อน',
                    `company_name` VARCHAR(255) NOT NULL COMMENT 'ชื่อสถานประกอบการ / องค์กร',
                    `business_type` VARCHAR(255) NULL COMMENT 'ประเภทธุรกิจ เช่น พัฒนาซอฟต์แวร์, เน็ตเวิร์ก, ดิจิทัลมีเดีย',
                    `province` VARCHAR(100) NOT NULL DEFAULT 'เชียงราย' COMMENT 'จังหวัดที่ตั้ง',
                    `address` TEXT NULL COMMENT 'ที่อยู่หรือรายละเอียดที่ตั้ง',
                    `internship_type` ENUM('internship', 'coop') NOT NULL DEFAULT 'internship' COMMENT 'ประเภท: internship=ฝึกงาน, coop=สหกิจศึกษา',
                    `major` VARCHAR(150) NOT NULL DEFAULT 'ทุกสาขาวิชา' COMMENT 'สาขาวิชาที่นักศึกษาไปฝึก',
                    `student_count` INT NOT NULL DEFAULT 1 COMMENT 'จำนวนนักศึกษา',
                    `student_names` TEXT NULL COMMENT 'รหัส/รายชื่อนักศึกษา (สำหรับอาจารย์ตรวจสอบภายใน ไม่แสดงสาธารณะ)',
                    `has_mou` TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'มีบันทึกข้อตกลงความร่วมมือ MOU: 1=มี, 0=ไม่มี',
                    `contact_person` VARCHAR(150) NULL COMMENT 'ผู้ประสานงาน / พี่เลี้ยง',
                    `contact_phone` VARCHAR(100) NULL COMMENT 'เบอร์โทร',
                    `contact_email` VARCHAR(150) NULL COMMENT 'อีเมล',
                    `website` VARCHAR(255) NULL COMMENT 'เว็บไซต์สถานประกอบการ',
                    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active' COMMENT 'สถานะการแสดงผล',
                    `notes` TEXT NULL COMMENT 'หมายเหตุ / ELOs ที่เกี่ยวข้อง',
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_year` (`academic_year`),
                    INDEX `idx_company` (`company_name`),
                    INDEX `idx_major` (`major`),
                    INDEX `idx_province` (`province`),
                    INDEX `idx_type` (`internship_type`),
                    INDEX `idx_status` (`status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
                $this->pdo->exec($sql);
            }
        } catch (Exception $e) {
            // Silently continue if table already exists or permission denied
        }
    }

    /**
     * Aliases for flexible method calling
     */
    public function getInternships($requestData) {
        return $this->getInternshipPlaces($requestData);
    }

    public function getInternshipList($requestData) {
        return $this->getInternshipPlaces($requestData);
    }

    public function adminGetInternships($requestData) {
        return $this->adminGetInternshipPlaces($requestData);
    }

    public function adminSaveInternship($requestData) {
        return $this->adminSaveInternshipPlace($requestData);
    }

    public function adminDeleteInternship($requestData) {
        return $this->adminDeleteInternshipPlace($requestData);
    }

    public function adminDeleteAllInternships($requestData) {
        return $this->adminDeleteAllInternshipPlaces($requestData);
    }

    public function adminImportInternships($requestData) {
        return $this->adminImportInternshipPlaces($requestData);
    }

    /**
     * Public: Get list of active internship places with search & filters
     * (PDPA Compliant: student_names hidden from public view)
     */
    public function getInternshipPlaces($requestData) {
        try {
            // Check if table exists
            $tableExists = $this->pdo->query("SHOW TABLES LIKE 'internship_places'")->fetchColumn();
            if (!$tableExists) {
                echo json_encode([
                    "success" => true,
                    "data" => [],
                    "pagination" => ["total" => 0, "page" => 1, "limit" => 12, "total_pages" => 1],
                    "filters" => ["years" => [], "majors" => [], "provinces" => []],
                    "stats" => ["total_companies" => 0, "total_students" => 0, "total_coop" => 0, "total_internship" => 0, "total_mou" => 0, "total_provinces" => 0]
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $search = trim((string)($requestData['search'] ?? ''));
            $major = trim((string)($requestData['major'] ?? ''));
            $year = trim((string)($requestData['year'] ?? $requestData['academic_year'] ?? ''));
            $type = trim((string)($requestData['type'] ?? $requestData['internship_type'] ?? ''));
            $province = trim((string)($requestData['province'] ?? ''));
            $hasMou = isset($requestData['has_mou']) && $requestData['has_mou'] !== '' ? (int)$requestData['has_mou'] : null;

            $page = max(1, (int)($requestData['page'] ?? 1));
            $limit = max(1, min(50, (int)($requestData['limit'] ?? 12)));
            $offset = ($page - 1) * $limit;

            $conditions = ["status = 'active'"];
            $params = [];

            if ($search !== '') {
                $conditions[] = "(company_name LIKE ? OR business_type LIKE ? OR province LIKE ? OR major LIKE ? OR notes LIKE ?)";
                $term = "%{$search}%";
                $params = array_merge($params, [$term, $term, $term, $term, $term]);
            }

            if ($major !== '' && $major !== 'all') {
                $conditions[] = "(major LIKE ? OR major = 'ทุกสาขาวิชา')";
                $params[] = "%{$major}%";
            }

            if ($year !== '' && $year !== 'all') {
                $conditions[] = "academic_year = ?";
                $params[] = $year;
            }

            if ($type !== '' && $type !== 'all') {
                $conditions[] = "internship_type = ?";
                $params[] = $type;
            }

            if ($province !== '' && $province !== 'all') {
                $conditions[] = "province LIKE ?";
                $params[] = "%{$province}%";
            }

            if ($hasMou !== null) {
                $conditions[] = "has_mou = ?";
                $params[] = $hasMou;
            }

            $whereSql = "WHERE " . implode(' AND ', $conditions);

            // Count total
            $countStmt = $this->pdo->prepare("SELECT COUNT(*) AS total FROM `internship_places` {$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            // Fetch records (anonymized: exclude sensitive student_names for public)
            $sql = "SELECT id, academic_year, semester, company_name, business_type, province, address, 
                           internship_type, major, student_count, has_mou, contact_person, website, 
                           status, notes, created_at
                    FROM `internship_places`
                    {$whereSql}
                    ORDER BY academic_year DESC, has_mou DESC, company_name ASC
                    LIMIT {$limit} OFFSET {$offset}";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $places = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch filter options
            $years = $this->pdo->query("SELECT DISTINCT academic_year FROM `internship_places` WHERE status = 'active' ORDER BY academic_year DESC")->fetchAll(PDO::FETCH_COLUMN);
            $majors = $this->pdo->query("SELECT DISTINCT major FROM `internship_places` WHERE status = 'active' AND major != '' ORDER BY major ASC")->fetchAll(PDO::FETCH_COLUMN);
            $provinces = $this->pdo->query("SELECT DISTINCT province FROM `internship_places` WHERE status = 'active' AND province != '' ORDER BY province ASC")->fetchAll(PDO::FETCH_COLUMN);

            // AUN-QA Key Performance Indicators
            $statsSql = "SELECT 
                COUNT(DISTINCT company_name) AS total_companies,
                COALESCE(SUM(student_count), 0) AS total_students,
                COUNT(CASE WHEN internship_type = 'coop' THEN 1 END) AS total_coop,
                COUNT(CASE WHEN internship_type = 'internship' THEN 1 END) AS total_internship,
                COUNT(CASE WHEN has_mou = 1 THEN 1 END) AS total_mou,
                COUNT(DISTINCT province) AS total_provinces
            FROM `internship_places` WHERE status = 'active'";
            $stats = $this->pdo->query($statsSql)->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "data" => $places,
                "pagination" => [
                    "total" => $total,
                    "page" => $page,
                    "limit" => $limit,
                    "total_pages" => ceil($total / $limit)
                ],
                "filters" => [
                    "years" => $years,
                    "majors" => $majors,
                    "provinces" => $provinces
                ],
                "stats" => $stats
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Public: Get AUN-QA Statistical Breakdown
     */
    public function getInternshipStats($requestData) {
        try {
            $tableExists = $this->pdo->query("SHOW TABLES LIKE 'internship_places'")->fetchColumn();
            if (!$tableExists) {
                echo json_encode([
                    "success" => true,
                    "stats" => [
                        "total_companies" => 0,
                        "total_students" => 0,
                        "total_mou" => 0,
                        "total_provinces" => 0,
                        "by_major" => [],
                        "by_year" => [],
                        "by_province" => []
                    ]
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $totalCompanies = (int)$this->pdo->query("SELECT COUNT(DISTINCT company_name) FROM `internship_places` WHERE status = 'active'")->fetchColumn();
            $totalStudents = (int)$this->pdo->query("SELECT COALESCE(SUM(student_count), 0) FROM `internship_places` WHERE status = 'active'")->fetchColumn();
            $totalMou = (int)$this->pdo->query("SELECT COUNT(*) FROM `internship_places` WHERE status = 'active' AND has_mou = 1")->fetchColumn();
            $totalProvinces = (int)$this->pdo->query("SELECT COUNT(DISTINCT province) FROM `internship_places` WHERE status = 'active'")->fetchColumn();

            // Students & Companies by Major
            $byMajor = $this->pdo->query("
                SELECT major, COUNT(DISTINCT company_name) AS companies_count, COALESCE(SUM(student_count), 0) AS students_count
                FROM `internship_places`
                WHERE status = 'active'
                GROUP BY major
                ORDER BY students_count DESC
            ")->fetchAll(PDO::FETCH_ASSOC);

            // Students by Academic Year
            $byYear = $this->pdo->query("
                SELECT academic_year, COUNT(DISTINCT company_name) AS companies_count, COALESCE(SUM(student_count), 0) AS students_count
                FROM `internship_places`
                WHERE status = 'active'
                GROUP BY academic_year
                ORDER BY academic_year ASC
            ")->fetchAll(PDO::FETCH_ASSOC);

            // Breakdown by Province
            $byProvince = $this->pdo->query("
                SELECT province, COUNT(DISTINCT company_name) AS companies_count, COALESCE(SUM(student_count), 0) AS students_count
                FROM `internship_places`
                WHERE status = 'active'
                GROUP BY province
                ORDER BY students_count DESC
                LIMIT 10
            ")->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "stats" => [
                    "total_companies" => $totalCompanies,
                    "total_students" => $totalStudents,
                    "total_mou" => $totalMou,
                    "total_provinces" => $totalProvinces,
                    "by_major" => $byMajor,
                    "by_year" => $byYear,
                    "by_province" => $byProvince
                ]
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Admin: Get all records with internal student names and full detail
     */
    public function adminGetInternshipPlaces($requestData) {
        $this->requireAdmin();

        try {
            // Check if table exists
            $tableExists = $this->pdo->query("SHOW TABLES LIKE 'internship_places'")->fetchColumn();
            if (!$tableExists) {
                echo json_encode([
                    "success" => false,
                    "table_missing" => true,
                    "data" => [],
                    "message" => "ยังไม่พบตาราง internship_places ในฐานข้อมูล กรุณารันคำสั่ง SQL หรือนำเข้าไฟล์ database/alumni_module_setup.sql"
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $search = trim((string)($requestData['search'] ?? ''));
            $year = trim((string)($requestData['year'] ?? ''));
            $major = trim((string)($requestData['major'] ?? ''));
            $status = trim((string)($requestData['status'] ?? ''));
            $type = trim((string)($requestData['type'] ?? ''));

            $page = max(1, (int)($requestData['page'] ?? 1));
            $limit = max(1, min(100, (int)($requestData['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $conditions = ["1=1"];
            $params = [];

            if ($search !== '') {
                $conditions[] = "(company_name LIKE ? OR business_type LIKE ? OR province LIKE ? OR major LIKE ? OR student_names LIKE ? OR notes LIKE ?)";
                $term = "%{$search}%";
                $params = array_merge($params, [$term, $term, $term, $term, $term, $term]);
            }

            if ($year !== '' && $year !== 'all') {
                $conditions[] = "academic_year = ?";
                $params[] = $year;
            }

            if ($major !== '' && $major !== 'all') {
                $conditions[] = "major LIKE ?";
                $params[] = "%{$major}%";
            }

            if ($status !== '' && $status !== 'all') {
                $conditions[] = "status = ?";
                $params[] = $status;
            }

            if ($type !== '' && $type !== 'all') {
                $conditions[] = "internship_type = ?";
                $params[] = $type;
            }

            $whereSql = "WHERE " . implode(' AND ', $conditions);

            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `internship_places` {$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "SELECT * FROM `internship_places` {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Filter options
            $years = $this->pdo->query("SELECT DISTINCT academic_year FROM `internship_places` ORDER BY academic_year DESC")->fetchAll(PDO::FETCH_COLUMN);

            // Stats
            $stats = $this->pdo->query("SELECT 
                COUNT(*) AS total_records,
                COUNT(DISTINCT company_name) AS total_companies,
                COALESCE(SUM(student_count), 0) AS total_students,
                COUNT(CASE WHEN has_mou = 1 THEN 1 END) AS total_mou,
                COUNT(CASE WHEN status = 'active' THEN 1 END) AS active_records
            FROM `internship_places`")->fetch(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "data" => $items,
                "pagination" => [
                    "total" => $total,
                    "page" => $page,
                    "limit" => $limit,
                    "total_pages" => ceil($total / $limit)
                ],
                "years" => $years,
                "stats" => $stats
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Admin: Save (Create or Update) single internship place
     */
    public function adminSaveInternshipPlace($requestData) {
        $this->requireAdmin();

        try {
            $id = !empty($requestData['id']) ? (int)$requestData['id'] : 0;
            $companyName = trim((string)($requestData['company_name'] ?? ''));
            if ($companyName === '') {
                echo json_encode(["success" => false, "message" => "กรุณากรอกชื่อสถานประกอบการ"]);
                return;
            }

            $academicYear = trim((string)($requestData['academic_year'] ?? date('Y') + 543));
            $semester = trim((string)($requestData['semester'] ?? 'ภาคเรียนที่ 1'));
            $businessType = trim((string)($requestData['business_type'] ?? ''));
            $province = trim((string)($requestData['province'] ?? 'เชียงราย'));
            $address = trim((string)($requestData['address'] ?? ''));
            $internshipType = in_array($requestData['internship_type'] ?? '', ['internship', 'coop'], true) ? $requestData['internship_type'] : 'internship';
            $major = trim((string)($requestData['major'] ?? 'ทุกสาขาวิชา'));
            $studentCount = max(1, (int)($requestData['student_count'] ?? 1));
            $studentNames = trim((string)($requestData['student_names'] ?? ''));
            $hasMou = !empty($requestData['has_mou']) ? 1 : 0;
            $contactPerson = trim((string)($requestData['contact_person'] ?? ''));
            $contactPhone = trim((string)($requestData['contact_phone'] ?? ''));
            $contactEmail = trim((string)($requestData['contact_email'] ?? ''));
            $website = trim((string)($requestData['website'] ?? ''));
            $status = in_array($requestData['status'] ?? '', ['active', 'inactive'], true) ? $requestData['status'] : 'active';
            $notes = trim((string)($requestData['notes'] ?? ''));

            if ($id > 0) {
                // Update
                $stmt = $this->pdo->prepare("UPDATE `internship_places` SET 
                    `academic_year` = ?, `semester` = ?, `company_name` = ?, `business_type` = ?, `province` = ?,
                    `address` = ?, `internship_type` = ?, `major` = ?, `student_count` = ?, `student_names` = ?,
                    `has_mou` = ?, `contact_person` = ?, `contact_phone` = ?, `contact_email` = ?, `website` = ?,
                    `status` = ?, `notes` = ?
                    WHERE `id` = ?");
                $stmt->execute([
                    $academicYear, $semester, $companyName, $businessType, $province,
                    $address, $internshipType, $major, $studentCount, $studentNames,
                    $hasMou, $contactPerson, $contactPhone, $contactEmail, $website,
                    $status, $notes, $id
                ]);
                $msg = "อัปเดตข้อมูลสถานประกอบการเรียบร้อยแล้ว";
            } else {
                // Insert
                $stmt = $this->pdo->prepare("INSERT INTO `internship_places` 
                    (`academic_year`, `semester`, `company_name`, `business_type`, `province`, `address`,
                     `internship_type`, `major`, `student_count`, `student_names`, `has_mou`,
                     `contact_person`, `contact_phone`, `contact_email`, `website`, `status`, `notes`)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $academicYear, $semester, $companyName, $businessType, $province, $address,
                    $internshipType, $major, $studentCount, $studentNames, $hasMou,
                    $contactPerson, $contactPhone, $contactEmail, $website, $status, $notes
                ]);
                $id = (int)$this->pdo->lastInsertId();
                $msg = "เพิ่มข้อมูลสถานประกอบการสำเร็จ";
            }

            echo json_encode(["success" => true, "id" => $id, "message" => $msg]);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Admin: Delete single internship record
     */
    public function adminDeleteInternshipPlace($requestData) {
        $this->requireAdmin();

        try {
            $id = (int)($requestData['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(["success" => false, "message" => "รหัสไม่ถูกต้อง"]);
                return;
            }

            $stmt = $this->pdo->prepare("DELETE FROM `internship_places` WHERE `id` = ?");
            $stmt->execute([$id]);

            echo json_encode(["success" => true, "message" => "ลบข้อมูลสถานประกอบการเรียบร้อยแล้ว"]);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Admin: Delete all internship records
     */
    public function adminDeleteAllInternshipPlaces($requestData) {
        $this->requireAdmin();

        try {
            $stmt = $this->pdo->prepare("DELETE FROM `internship_places`");
            $stmt->execute();
            $deletedCount = $stmt->rowCount();

            try {
                $this->pdo->exec("ALTER TABLE `internship_places` AUTO_INCREMENT = 1");
            } catch (\Throwable $t) {
                // Ignore if not permitted
            }

            echo json_encode([
                "success" => true,
                "count" => $deletedCount,
                "message" => "ลบข้อมูลสถานประกอบการทั้งหมดเรียบร้อยแล้ว ({$deletedCount} รายการ)"
            ], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการลบข้อมูล: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: Batch Import from Excel/CSV parsed JSON
     * Smart Normalizer: Supports standard format and official university letter format (ที่, วันที่, เรียน, รายชื่อนักศึกษา, จำนวน, สถานที่ฝึกงาน, ระยะเวลา, โปรแกรมวิชา)
     */
    public function adminImportInternshipPlaces($requestData) {
        $this->requireAdmin();

        try {
            $items = $requestData['items'] ?? [];
            if (!is_array($items) || count($items) === 0) {
                echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลสำหรับนำเข้า กรุณาตรวจสอบไฟล์"]);
                return;
            }

            $clearExisting = !empty($requestData['clear_existing']);
            $defaultYear = trim((string)($requestData['default_year'] ?? ''));

            $this->pdo->beginTransaction();

            if ($clearExisting) {
                $this->pdo->exec("DELETE FROM `internship_places`");
            }

            $stmt = $this->pdo->prepare("INSERT INTO `internship_places` 
                (`academic_year`, `semester`, `company_name`, `business_type`, `province`, `address`,
                 `internship_type`, `major`, `student_count`, `student_names`, `has_mou`,
                 `contact_person`, `contact_phone`, `contact_email`, `website`, `status`, `notes`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

            $successCount = 0;
            foreach ($items as $row) {
                // 1. Company Name & Contact Person
                $companyName = trim((string)($row['company_name'] ?? $row['ชื่อสถานประกอบการ'] ?? $row['บริษัท'] ?? $row['องค์กร'] ?? ''));
                $contactPerson = trim((string)($row['contact_person'] ?? $row['ผู้ติดต่อ'] ?? $row['พี่เลี้ยง'] ?? ''));

                if ($companyName === '' && !empty($row['เรียน'])) {
                    $rawTo = trim((string)$row['เรียน']);
                    if (preg_match('/^(?:เรียน\s*)?(ผู้จัดการ|ผู้อำนวยการ|กรรมการผู้จัดการ|หัวหน้าฝ่าย|ฝ่ายบุคคล)?\s*(.+)$/u', $rawTo, $m)) {
                        if (!empty($m[1]) && empty($contactPerson)) {
                            $contactPerson = $m[1];
                        }
                        $companyName = trim($m[2] ?? '');
                    } else {
                        $companyName = $rawTo;
                    }
                }

                if ($companyName === '' && !empty($row['สถานที่ฝึกงาน'])) {
                    $lines = preg_split('/[\r\n]+/', trim((string)$row['สถานที่ฝึกงาน']));
                    if (!empty($lines[0])) {
                        $companyName = trim($lines[0]);
                    }
                }

                if ($companyName === '' && !empty($row['สถานที่ฝึกประสบการณ์'])) {
                    $lines = preg_split('/[\r\n]+/', trim((string)$row['สถานที่ฝึกประสบการณ์']));
                    if (!empty($lines[0])) {
                        $companyName = trim($lines[0]);
                    }
                }

                if ($companyName === '' && !empty($row['ที่อยู่'])) {
                    $lines = preg_split('/[\r\n]+/', trim((string)$row['ที่อยู่']));
                    if (!empty($lines[0])) {
                        $firstLine = trim($lines[0]);
                        if (preg_match('/(บริษัท|ห้างหุ้นส่วน|หจก|บจก|ร้าน|สำนักงาน|กลุ่มงาน|โรงพยาบาล|ศูนย์|เทศบาล|อบต|Co\.,?\s*Ltd|จำกัด)/iu', $firstLine)) {
                            $companyName = $firstLine;
                        } elseif (preg_match('/^([^\d]+?)(?:\s+\d+|\s+เลขที่|\s+หมู่)/u', $firstLine, $m)) {
                            $companyName = trim($m[1]);
                        } else {
                            $companyName = $firstLine;
                        }
                    }
                }

                if ($companyName === '') continue;

                // Clean company name if attached to house/street address (e.g. Book2.xlsx)
                if (preg_match('/^(.+?(?:จำกัด|\(มหาชน\)|Co\.,?\s*Ltd\.?|Inc\.?))\s*(?:เลขที่|\d+[\d\/\-]*|หมู่|ถ\.|ตำบล|ต\.|อำเภอ|อ\.|จ\.|จังหวัด|\(|$)/ui', $companyName, $mSuffix)) {
                    $companyName = trim($mSuffix[1]);
                } elseif (preg_match('/^([^\d]+?)\s+(?:เลขที่|\d+[\d\/\-]*\s+).*$/u', $companyName, $mHouse)) {
                    if (mb_strlen(trim($mHouse[1]), 'UTF-8') > 3) {
                        $companyName = trim($mHouse[1]);
                    }
                }

                // Preserve full contact person name/title as provided (e.g. ผู้จัดการห้างหุ้นส่วนจำกัด เควีซี คอมพิวเตอร์ เชียงราย)
                if ($contactPerson !== '') {
                    $contactPerson = preg_replace('/^(?:เรียน\s*)/u', '', $contactPerson);
                    $contactPerson = trim($contactPerson);
                }

                // 2. Major (โปรแกรมวิชา / สาขาวิชา)
                $major = trim((string)($row['major'] ?? $row['โปรแกรมวิชา'] ?? $row['สาขาวิชา'] ?? $row['สาขา'] ?? $row['หลักสูตร'] ?? 'ทุกสาขาวิชา'));

                // 3. Student Count & Names
                $studentNames = trim((string)($row['student_names'] ?? $row['รายชื่อนักศึกษา'] ?? $row['นักศึกษา'] ?? $row['ชื่อ-สกุล'] ?? ''));
                $rawCount = trim((string)($row['student_count'] ?? $row['จำนวน'] ?? $row['จำนวนนักศึกษา'] ?? $row['จำนวนคน'] ?? ''));
                $arabicCount = (int)$this->thaiToArabic($rawCount);

                if ($arabicCount <= 0 && $studentNames !== '') {
                    $lines = array_filter(preg_split('/[\r\n]+/', $studentNames));
                    $arabicCount = count($lines);
                }
                $studentCount = max(1, $arabicCount);

                // 4. Address & Province
                $rawAddress = trim((string)($row['address'] ?? $row['สถานที่ฝึกงาน'] ?? $row['ที่ตั้ง'] ?? $row['ที่อยู่'] ?? ''));
                $address = $this->thaiToArabic($rawAddress);
                $province = trim((string)($row['province'] ?? $row['จังหวัด'] ?? ''));
                if ($province === '') {
                    $province = $this->detectProvinceFromText($rawAddress);
                }

                // 5. Contact Phone
                $contactPhone = trim((string)($row['contact_phone'] ?? $row['เบอร์โทร'] ?? $row['โทรศัพท์'] ?? ''));
                if ($contactPhone === '' && preg_match('/(?:Tel\.?|โทร\.?)\s*([0-9\s\-๐-๙]+)/ui', $rawAddress, $pm)) {
                    $contactPhone = preg_replace('/[^\d]/', '', $this->thaiToArabic($pm[1]));
                }

                // 6. Academic Year
                $academicYear = trim((string)($row['academic_year'] ?? $row['ปีการศึกษา'] ?? ''));
                if ($academicYear === '') {
                    $dateText = $this->thaiToArabic((string)($row['วันที่'] ?? $row['ระยะเวลา'] ?? ''));
                    if (preg_match('/(\d{2,4})$/', trim($dateText), $ym) || preg_match('/[\s\.\-](\d{2})\b/', $dateText, $ym)) {
                        $y = (int)$ym[1];
                        $academicYear = ($y < 100) ? (string)(2500 + $y) : (string)$y;
                    } elseif ($defaultYear !== '') {
                        $academicYear = $defaultYear;
                    } else {
                        $academicYear = (string)(date('Y') + 543);
                    }
                } else {
                    $academicYear = $this->thaiToArabic($academicYear);
                }

                // 7. Notes: Record document number & period
                $docNo = trim((string)($row['ที่'] ?? $row['เลขที่หนังสือ'] ?? ''));
                $period = trim((string)($row['ระยะเวลา'] ?? $row['ช่วงเวลา'] ?? ''));
                $existingNotes = trim((string)($row['notes'] ?? $row['หมายเหตุ'] ?? ''));
                $noteParts = [];
                if ($docNo !== '') $noteParts[] = "เลขที่หนังสือ: " . $this->thaiToArabic($docNo);
                if ($period !== '') $noteParts[] = "ระยะเวลา: " . $this->thaiToArabic($period);
                if ($existingNotes !== '') $noteParts[] = $existingNotes;
                $notes = implode(' | ', $noteParts);

                // 8. Other Fields
                $semester = trim((string)($row['semester'] ?? $row['ภาคเรียน'] ?? 'ภาคเรียนที่ 1'));
                $businessType = trim((string)($row['business_type'] ?? $row['ประเภทธุรกิจ'] ?? $row['ลักษณะงาน'] ?? ''));

                $rawType = trim((string)($row['internship_type'] ?? $row['ประเภทการฝึก'] ?? $row['ประเภท'] ?? 'internship'));
                $internshipType = (stripos($rawType, 'coop') !== false || stripos($rawType, 'สหกิจ') !== false) ? 'coop' : 'internship';

                $rawMou = $row['has_mou'] ?? $row['MOU'] ?? $row['mou'] ?? 0;
                $hasMou = ($rawMou === 1 || $rawMou === '1' || stripos((string)$rawMou, 'มี') !== false || stripos((string)$rawMou, 'yes') !== false) ? 1 : 0;

                $contactEmail = trim((string)($row['contact_email'] ?? $row['อีเมล'] ?? ''));
                $website = trim((string)($row['website'] ?? $row['เว็บไซต์'] ?? ''));
                $status = 'active';

                $companyName = mb_substr($companyName, 0, 250, 'UTF-8');
                $major = mb_substr($major, 0, 150, 'UTF-8');
                $province = mb_substr($province, 0, 95, 'UTF-8');
                $contactPerson = mb_substr($contactPerson, 0, 150, 'UTF-8');
                $contactPhone = mb_substr($contactPhone, 0, 95, 'UTF-8');
                $contactEmail = mb_substr($contactEmail, 0, 150, 'UTF-8');
                $website = mb_substr($website, 0, 250, 'UTF-8');
                $businessType = mb_substr($businessType, 0, 250, 'UTF-8');
                $academicYear = mb_substr($academicYear, 0, 10, 'UTF-8');
                $semester = mb_substr($semester, 0, 50, 'UTF-8');

                $stmt->execute([
                    $academicYear, $semester, $companyName, $businessType, $province, $address,
                    $internshipType, $major, $studentCount, $studentNames, $hasMou,
                    $contactPerson, $contactPhone, $contactEmail, $website, $status, $notes
                ]);
                $successCount++;
            }

            if ($this->pdo->inTransaction()) {
                $this->pdo->commit();
            }

            echo json_encode([
                "success" => true,
                "count" => $successCount,
                "message" => "นำเข้าข้อมูลสถานประกอบการสำเร็จทั้งหมด {$successCount} รายการ"
            ], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการนำเข้า: " . $e->getMessage()]);
        }
    }

    private function thaiToArabic($str) {
        if (!$str && $str !== 0 && $str !== '0') return '';
        $thai = ['๐','๑','๒','๓','๔','๕','๖','๗','๘','๙'];
        $arabic = ['0','1','2','3','4','5','6','7','8','9'];
        return str_replace($thai, $arabic, (string)$str);
    }

    private function detectProvinceFromText($text) {
        if (!$text) return 'เชียงราย';
        $provinces = [
            'เชียงราย', 'เชียงใหม่', 'พะเยา', 'ลำปาง', 'ลำพูน', 'แพร่', 'น่าน', 'แม่ฮ่องสอน',
            'พิษณุโลก', 'สุโขทัย', 'อุตรดิตถ์', 'ตาก', 'กำแพงเพชร', 'พิจิตร', 'เพชรบูรณ์', 'นครสวรรค์', 'อุทัยธานี',
            'กรุงเทพ', 'กทม', 'นนทบุรี', 'ปทุมธานี', 'สมุทรปราการ', 'สมุทรสาคร', 'สมุทรสงคราม', 'นครปฐม',
            'อยุธยา', 'สระบุรี', 'ลพบุรี', 'ชลบุรี', 'ระยอง', 'จันทบุรี', 'ขอนแก่น', 'โคราช', 'นครราชสีมา',
            'อุบลราชธานี', 'อุดรธานี', 'ภูเก็ต', 'สงขลา', 'สุราษฎร์ธานี'
        ];
        foreach ($provinces as $p) {
            if (mb_stripos($text, $p) !== false) {
                return ($p === 'กทม' || $p === 'กรุงเทพ') ? 'กรุงเทพมหานคร' : $p;
            }
        }
        return 'เชียงราย';
    }

    private function requireAdmin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "ต้องเข้าสู่ระบบแอดมินก่อน"]);
            exit;
        }
    }
}

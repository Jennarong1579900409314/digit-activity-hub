<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * api/controllers/EmployerSurveyController.php
 * คอนโทรลเลอร์สำหรับระบบประเมินความพึงพอใจของผู้ใช้บัณฑิต (Employer Satisfaction Survey)
 * คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
 */

require_once __DIR__ . '/../../config/employer_survey_db.php';

class EmployerSurveyController {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
        ensureEmployerSurveyTables($this->pdo);
    }

    /**
     * Public: ดึงข้อคำถามที่เปิดใช้งาน สำหรับแสดงบนแบบประเมิน
     */
    public function getEmployerSurveyQuestions($requestData = []) {
        try {
            $stmt = $this->pdo->prepare("SELECT id, category, question_text, description, order_num FROM employer_survey_questions WHERE is_active = 1 ORDER BY order_num ASC, id ASC");
            $stmt->execute();
            $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Group by category
            $categories = [];
            foreach ($questions as $q) {
                $cat = $q['category'];
                if (!isset($categories[$cat])) {
                    $categories[$cat] = [];
                }
                $categories[$cat][] = $q;
            }

            echo json_encode([
                "success" => true,
                "total" => count($questions),
                "questions" => $questions,
                "categories" => $categories
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "ไม่สามารถดึงข้อคำถามได้: " . $e->getMessage()]);
        }
    }

    /**
     * Public: บันทึกผลการประเมินจากสถานประกอบการ / นายจ้าง
     */
    public function submitEmployerSurvey($requestData) {
        $companyName     = trim((string)($requestData['company_name'] ?? ''));
        $companyProvince = trim((string)($requestData['company_province'] ?? ''));
        $evaluatorName   = trim((string)($requestData['evaluator_name'] ?? ''));
        $evaluatorPos    = trim((string)($requestData['evaluator_position'] ?? ''));
        $evaluatorEmail  = trim((string)($requestData['evaluator_email'] ?? ''));
        $evaluatorPhone  = trim((string)($requestData['evaluator_phone'] ?? ''));
        $workDuration    = trim((string)($requestData['work_duration'] ?? ''));

        $alumniId   = !empty($requestData['alumni_id']) ? (int)$requestData['alumni_id'] : null;
        $studentId  = trim((string)($requestData['student_id'] ?? '')) ?: null;
        $alumniName = trim((string)($requestData['alumni_name'] ?? '')) ?: null;
        $alumniMajor = trim((string)($requestData['alumni_major'] ?? '')) ?: null;

        $strengths    = trim((string)($requestData['strengths'] ?? ''));
        $improvements = trim((string)($requestData['improvements'] ?? ''));
        $willingToHire = trim((string)($requestData['willing_to_hire_again'] ?? ''));
        $coopInterest = isset($requestData['coop_interest']) ? (int)$requestData['coop_interest'] : 0;
        $feedback     = trim((string)($requestData['feedback'] ?? ''));

        // Validate basic inputs
        if ($companyName === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อสถานประกอบการ / หน่วยงาน"]);
            return;
        }
        if ($evaluatorName === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อ-นามสกุลของผู้ประเมิน"]);
            return;
        }

        // Parse answers
        $rawAnswers = $requestData['answers'] ?? [];
        if (is_string($rawAnswers)) {
            $rawAnswers = json_decode($rawAnswers, true) ?? [];
        }

        if (empty($rawAnswers) || !is_array($rawAnswers)) {
            echo json_encode(["success" => false, "message" => "กรุณาตอบแบบประเมินให้ครบถ้วนทุกข้อ"]);
            return;
        }

        // Fetch active questions to verify completion
        $stmtActive = $this->pdo->query("SELECT id FROM employer_survey_questions WHERE is_active = 1");
        $activeQids = $stmtActive->fetchAll(PDO::FETCH_COLUMN);

        $scores = [];
        $validAnswers = [];
        foreach ($activeQids as $qid) {
            if (!isset($rawAnswers[$qid]) || !is_numeric($rawAnswers[$qid])) {
                echo json_encode(["success" => false, "message" => "กรุณาตอบแบบประเมินให้ครบทุกข้อก่อนส่งข้อมูลครับ"]);
                return;
            }
            $scoreVal = (int)$rawAnswers[$qid];
            if ($scoreVal < 1 || $scoreVal > 5) {
                echo json_encode(["success" => false, "message" => "คะแนนการประเมินต้องอยู่ระหว่าง 1 ถึง 5"]);
                return;
            }
            $scores[] = $scoreVal;
            $validAnswers[$qid] = $scoreVal;
        }

        $overallScore = count($scores) > 0 ? round(array_sum($scores) / count($scores), 2) : 0.00;
        $token = bin2hex(random_bytes(16));
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: '') : ($_SERVER['REMOTE_ADDR'] ?? '');
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);

        try {
            $this->pdo->beginTransaction();

            $stmtIns = $this->pdo->prepare("INSERT INTO employer_surveys 
                (token, alumni_id, student_id, alumni_name, alumni_major, company_name, company_province, evaluator_name, evaluator_position, evaluator_email, evaluator_phone, work_duration, overall_score, strengths, improvements, willing_to_hire_again, coop_interest, feedback, ip_address, user_agent, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmtIns->execute([
                $token,
                $alumniId,
                $studentId,
                $alumniName,
                $alumniMajor,
                $companyName,
                $companyProvince,
                $evaluatorName,
                $evaluatorPos,
                $evaluatorEmail,
                $evaluatorPhone,
                $workDuration,
                $overallScore,
                $strengths,
                $improvements,
                $willingToHire,
                $coopInterest,
                $feedback,
                $ip,
                $ua
            ]);
            $surveyId = (int)$this->pdo->lastInsertId();

            $stmtAns = $this->pdo->prepare("INSERT INTO employer_survey_answers (survey_id, question_id, score) VALUES (?, ?, ?)");
            foreach ($validAnswers as $qid => $sc) {
                $stmtAns->execute([$surveyId, $qid, $sc]);
            }

            $this->pdo->commit();

            echo json_encode([
                "success" => true,
                "message" => "บันทึกผลการประเมินความพึงพอใจเรียบร้อยแล้ว คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย ขอขอบพระคุณเป็นอย่างยิ่งครับ",
                "token" => $token,
                "survey_id" => $surveyId,
                "overall_score" => $overallScore
            ]);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage()]);
        }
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
     * Admin: ดึงสถิติภาพรวมและการวิเคราะห์ความพึงพอใจผู้ใช้บัณฑิต
     */
    public function adminGetEmployerSurveyStats($requestData = []) {
        $this->requireAdmin();
        try {
            // Overall survey count & average
            $stmtOverall = $this->pdo->query("SELECT 
                COUNT(*) as total_count,
                AVG(overall_score) as overall_mean,
                MIN(overall_score) as min_score,
                MAX(overall_score) as max_score
                FROM employer_surveys");
            $overall = $stmtOverall->fetch(PDO::FETCH_ASSOC);

            $totalCount = (int)($overall['total_count'] ?? 0);
            $overallMean = $totalCount > 0 ? round((float)$overall['overall_mean'], 2) : 0.00;
            $satisfactionPercent = $totalCount > 0 ? round(($overallMean / 5.00) * 100, 1) : 0.0;

            // Level interpretation
            $levelText = 'ไม่มีข้อมูล';
            $levelBadge = 'bg-slate-100 text-slate-700';
            if ($totalCount > 0) {
                if ($overallMean >= 4.50) {
                    $levelText = 'มากที่สุด (Excellent)';
                    $levelBadge = 'bg-emerald-100 text-emerald-800 border-emerald-300';
                } elseif ($overallMean >= 3.50) {
                    $levelText = 'มาก (Good)';
                    $levelBadge = 'bg-blue-100 text-blue-800 border-blue-300';
                } elseif ($overallMean >= 2.50) {
                    $levelText = 'ปานกลาง (Moderate)';
                    $levelBadge = 'bg-amber-100 text-amber-800 border-amber-300';
                } elseif ($overallMean >= 1.50) {
                    $levelText = 'น้อย (Low)';
                    $levelBadge = 'bg-orange-100 text-orange-800 border-orange-300';
                } else {
                    $levelText = 'น้อยที่สุด (Very Low)';
                    $levelBadge = 'bg-rose-100 text-rose-800 border-rose-300';
                }
            }

            // Category Breakdown
            $stmtCat = $this->pdo->query("SELECT 
                q.category,
                COUNT(a.id) as answer_count,
                AVG(a.score) as cat_mean
                FROM employer_survey_questions q
                LEFT JOIN employer_survey_answers a ON q.id = a.question_id
                WHERE q.is_active = 1
                GROUP BY q.category
                ORDER BY q.order_num ASC");
            $catStats = [];
            while ($row = $stmtCat->fetch(PDO::FETCH_ASSOC)) {
                $cMean = $row['cat_mean'] !== null ? round((float)$row['cat_mean'], 2) : 0.00;
                $catStats[] = [
                    'category' => $row['category'],
                    'mean' => $cMean,
                    'percent' => round(($cMean / 5.00) * 100, 1)
                ];
            }

            // Question Breakdown (Ranking highest to lowest for Skill Gap Analysis)
            $stmtQ = $this->pdo->query("SELECT 
                q.id,
                q.category,
                q.question_text,
                q.order_num,
                COUNT(a.id) as total_responses,
                AVG(a.score) as mean_score,
                SUM(CASE WHEN a.score = 5 THEN 1 ELSE 0 END) as score_5,
                SUM(CASE WHEN a.score = 4 THEN 1 ELSE 0 END) as score_4,
                SUM(CASE WHEN a.score = 3 THEN 1 ELSE 0 END) as score_3,
                SUM(CASE WHEN a.score = 2 THEN 1 ELSE 0 END) as score_2,
                SUM(CASE WHEN a.score = 1 THEN 1 ELSE 0 END) as score_1
                FROM employer_survey_questions q
                LEFT JOIN employer_survey_answers a ON q.id = a.question_id
                WHERE q.is_active = 1
                GROUP BY q.id, q.category, q.question_text, q.order_num
                ORDER BY q.order_num ASC, q.id ASC");
            $questionStats = [];
            while ($row = $stmtQ->fetch(PDO::FETCH_ASSOC)) {
                $qMean = $row['mean_score'] !== null ? round((float)$row['mean_score'], 2) : 0.00;
                $questionStats[] = [
                    'id' => (int)$row['id'],
                    'category' => $row['category'],
                    'question_text' => $row['question_text'],
                    'mean' => $qMean,
                    'percent' => round(($qMean / 5.00) * 100, 1),
                    'total_responses' => (int)$row['total_responses'],
                    'dist' => [
                        '5' => (int)$row['score_5'],
                        '4' => (int)$row['score_4'],
                        '3' => (int)$row['score_3'],
                        '2' => (int)$row['score_2'],
                        '1' => (int)$row['score_1']
                    ]
                ];
            }

            // Recent Qualitative feedback (Strengths & Improvements)
            $stmtQual = $this->pdo->query("SELECT company_name, evaluator_name, evaluator_position, strengths, improvements, feedback, created_at 
                FROM employer_surveys 
                WHERE (strengths IS NOT NULL AND strengths != '') 
                   OR (improvements IS NOT NULL AND improvements != '') 
                   OR (feedback IS NOT NULL AND feedback != '')
                ORDER BY created_at DESC LIMIT 15");
            $recentFeedback = $stmtQual->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "summary" => [
                    "total_count" => $totalCount,
                    "overall_mean" => $overallMean,
                    "satisfaction_percent" => $satisfactionPercent,
                    "level_text" => $levelText,
                    "level_badge" => $levelBadge
                ],
                "category_stats" => $catStats,
                "question_stats" => $questionStats,
                "recent_feedback" => $recentFeedback
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "ไม่สามารถดึงสถิติได้: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: ดึงรายการประเมินทั้งหมด (พร้อมค้นหาและ Pagination)
     */
    public function adminGetEmployerSurveyList($requestData = []) {
        $this->requireAdmin();
        $search = trim((string)($requestData['search'] ?? ''));
        $page = max(1, (int)($requestData['page'] ?? 1));
        $limit = max(10, min(100, (int)($requestData['limit'] ?? 20)));
        $offset = ($page - 1) * $limit;

        $where = " 1=1 ";
        $params = [];

        if ($search !== '') {
            $where .= " AND (company_name LIKE ? OR evaluator_name LIKE ? OR alumni_name LIKE ? OR student_id LIKE ?) ";
            $sParam = "%$search%";
            $params = [$sParam, $sParam, $sParam, $sParam];
        }

        try {
            $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM employer_surveys WHERE $where");
            $stmtCount->execute($params);
            $total = (int)$stmtCount->fetchColumn();

            $stmtList = $this->pdo->prepare("SELECT id, token, alumni_id, student_id, alumni_name, alumni_major, company_name, company_province, evaluator_name, evaluator_position, evaluator_email, evaluator_phone, work_duration, overall_score, created_at 
                FROM employer_surveys 
                WHERE $where 
                ORDER BY created_at DESC 
                LIMIT $limit OFFSET $offset");
            $stmtList->execute($params);
            $list = $stmtList->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "total" => $total,
                "page" => $page,
                "limit" => $limit,
                "total_pages" => ceil($total / $limit),
                "list" => $list
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: ดึงรายละเอียดผลการประเมินรายฉบับ
     */
    public function adminGetEmployerSurveyDetail($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสแบบประเมิน"]);
            return;
        }

        try {
            $stmt = $this->pdo->prepare("SELECT * FROM employer_surveys WHERE id = ? LIMIT 1");
            $stmt->execute([$id]);
            $survey = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$survey) {
                echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลแบบประเมินนี้"]);
                return;
            }

            // Answers with question info
            $stmtAns = $this->pdo->prepare("SELECT 
                a.question_id,
                a.score,
                a.comment,
                q.category,
                q.question_text,
                q.description,
                q.order_num
                FROM employer_survey_answers a
                JOIN employer_survey_questions q ON a.question_id = q.id
                WHERE a.survey_id = ?
                ORDER BY q.order_num ASC, q.id ASC");
            $stmtAns->execute([$id]);
            $answers = $stmtAns->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "survey" => $survey,
                "answers" => $answers
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: ลบผลการประเมิน
     */
    public function adminDeleteEmployerSurvey($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสแบบประเมินที่ต้องการลบ"]);
            return;
        }

        try {
            $stmt = $this->pdo->prepare("DELETE FROM employer_surveys WHERE id = ?");
            $stmt->execute([$id]);
            // Answers are deleted via CASCADE or manually
            $this->pdo->prepare("DELETE FROM employer_survey_answers WHERE survey_id = ?")->execute([$id]);

            echo json_encode(["success" => true, "message" => "ลบผลการประเมินเรียบร้อยแล้ว"]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการลบ: " . $e->getMessage()]);
        }
    }

    // =========================================================================
    // QUESTION MANAGEMENT (เพิ่ม / แก้ไข / ลบ / สลับสถานะ ข้อคำถาม)
    // =========================================================================

    /**
     * Admin: ดึงรายการข้อคำถามทั้งหมดสำหรับหน้าจัดการ (รวมคำถามที่ปิดใช้งาน)
     */
    public function adminGetQuestions($requestData = []) {
        $this->requireAdmin();
        try {
            $stmt = $this->pdo->query("SELECT id, category, question_text, description, order_num, is_active, created_at, updated_at 
                FROM employer_survey_questions 
                ORDER BY order_num ASC, id ASC");
            $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch distinct categories for easy selection
            $stmtCat = $this->pdo->query("SELECT DISTINCT category FROM employer_survey_questions WHERE category IS NOT NULL AND category != '' ORDER BY category ASC");
            $categories = $stmtCat->fetchAll(PDO::FETCH_COLUMN);

            echo json_encode([
                "success" => true,
                "questions" => $questions,
                "categories" => $categories
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: เพิ่ม หรือ แก้ไขข้อคำถาม
     */
    public function adminSaveQuestion($requestData) {
        $this->requireAdmin();
        $id = !empty($requestData['id']) ? (int)$requestData['id'] : null;
        $category = trim((string)($requestData['category'] ?? ''));
        $questionText = trim((string)($requestData['question_text'] ?? ''));
        $description = trim((string)($requestData['description'] ?? ''));
        $orderNum = isset($requestData['order_num']) ? (int)$requestData['order_num'] : 0;
        $isActive = isset($requestData['is_active']) ? (int)$requestData['is_active'] : 1;

        if ($category === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุหมวดหมู่ของข้อคำถาม"]);
            return;
        }
        if ($questionText === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุข้อความคำถาม"]);
            return;
        }

        try {
            if ($id && $id > 0) {
                // Update
                $stmt = $this->pdo->prepare("UPDATE employer_survey_questions 
                    SET category = ?, question_text = ?, description = ?, order_num = ?, is_active = ?, updated_at = NOW() 
                    WHERE id = ?");
                $stmt->execute([$category, $questionText, $description, $orderNum, $isActive, $id]);
                echo json_encode(["success" => true, "message" => "บันทึกการแก้ไขข้อคำถามเรียบร้อยแล้ว"]);
            } else {
                // Insert
                if ($orderNum === 0) {
                    $maxOrder = (int)$this->pdo->query("SELECT MAX(order_num) FROM employer_survey_questions")->fetchColumn();
                    $orderNum = $maxOrder + 1;
                }
                $stmt = $this->pdo->prepare("INSERT INTO employer_survey_questions 
                    (category, question_text, description, order_num, is_active, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, NOW(), NOW())");
                $stmt->execute([$category, $questionText, $description, $orderNum, $isActive]);
                echo json_encode(["success" => true, "message" => "เพิ่มข้อคำถามใหม่เรียบร้อยแล้ว"]);
            }
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการบันทึกข้อคำถาม: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: ลบข้อคำถาม
     */
    public function adminDeleteQuestion($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสข้อคำถามที่ต้องการลบ"]);
            return;
        }

        try {
            // Check if there are answers referencing this question
            $stmtCheck = $this->pdo->prepare("SELECT COUNT(*) FROM employer_survey_answers WHERE question_id = ?");
            $stmtCheck->execute([$id]);
            $answersCount = (int)$stmtCheck->fetchColumn();

            if ($answersCount > 0) {
                // To protect historical evaluation data integrity, toggle inactive instead of hard delete
                $stmtToggle = $this->pdo->prepare("UPDATE employer_survey_questions SET is_active = 0, updated_at = NOW() WHERE id = ?");
                $stmtToggle->execute([$id]);
                echo json_encode([
                    "success" => true, 
                    "message" => "ข้อคำถามนี้มีข้อมูลการประเมินในระบบแล้ว จึงทำการ 'ปิดการใช้งาน' ให้แทน เพื่อรักษาความสมบูรณ์ของรายงานประวัติเดิมครับ"
                ]);
                return;
            }

            $stmtDel = $this->pdo->prepare("DELETE FROM employer_survey_questions WHERE id = ?");
            $stmtDel->execute([$id]);
            echo json_encode(["success" => true, "message" => "ลบข้อคำถามเรียบร้อยแล้ว"]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการลบ: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: สลับสถานะเปิด/ปิดการใช้งานข้อคำถาม
     */
    public function adminToggleQuestionStatus($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสข้อคำถาม"]);
            return;
        }

        try {
            $stmt = $this->pdo->prepare("UPDATE employer_survey_questions SET is_active = IF(is_active = 1, 0, 1), updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true, "message" => "เปลี่ยนสถานะข้อคำถามเรียบร้อยแล้ว"]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: รีเซ็ตเป็นข้อคำถามมาตรฐานของมหาวิทยาลัย
     */
    public function adminResetDefaultQuestions($requestData = []) {
        $this->requireAdmin();
        try {
            seedDefaultEmployerQuestions($this->pdo, true);
            echo json_encode(["success" => true, "message" => "รีเซ็ตข้อคำถามเป็นชุดมาตรฐานของมหาวิทยาลัยเรียบร้อยแล้ว"]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()]);
        }
    }
}

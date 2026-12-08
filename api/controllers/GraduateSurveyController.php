<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * api/controllers/GraduateSurveyController.php
 * คอนโทรลเลอร์จัดการแบบสอบถามเพื่อติดตามภาวะการมีงานทำของบัณฑิต
 * คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../config/graduate_survey_db.php';

class GraduateSurveyController {
    private $pdo;

    public function __construct(PDO $pdo = null) {
        if ($pdo === null) {
            $this->pdo = get_db_connection();
        } else {
            $this->pdo = $pdo;
        }
        ensureGraduateSurveyTables($this->pdo);
    }

    /**
     * ดึงรายการคำถามสำหรับตอนที่ 3 (แบบประเมินตนเอง Likert 4 ระดับ)
     */
    public function getGraduateSurveyQuestions($data = []) {
        $this->getQuestions($data);
    }

    public function getQuestions($data = []) {
        try {
            $stmt = $this->pdo->query("SELECT id, category, question_text, description, order_num 
                                      FROM graduate_survey_questions 
                                      WHERE is_active = 1 
                                      ORDER BY order_num ASC, id ASC");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $grouped = [];
            foreach ($rows as $r) {
                $cat = $r['category'];
                if (!isset($grouped[$cat])) {
                    $grouped[$cat] = [];
                }
                $grouped[$cat][] = $r;
            }

            echo json_encode([
                'success' => true,
                'data' => $rows,
                'grouped' => $grouped
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * ค้นหาและดึงข้อมูลพื้นฐานของนักศึกษา/ศิษย์เก่าเพื่อ Auto-Fill
     */
    public function lookupGraduateStudent($data = []) {
        $this->lookupStudent($data);
    }

    public function lookupStudent($data = []) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized: Admin session required']);
            return;
        }

        $query = trim((string)($data['query'] ?? ''));
        if ($query === '') {
            echo json_encode(['success' => false, 'message' => 'กรุณาระบุรหัสนักศึกษาหรือเลขบัตรประชาชน']);
            return;
        }

        try {
            $student = null;

            // 1. ค้นหาจาก alumni table ก่อน (เฉพาะผู้ที่ขึ้นทะเบียนศิษย์เก่าแล้วเท่านั้น)
            $almStmt = $this->pdo->prepare("SELECT id, student_id, citizen_id, prefix, first_name, last_name, nickname, major, program_type, grad_year, company, position, contact_phone, contact_email, address, career_field, work_province, salary_range, skills, can_mentor, can_speaker, mentor_topics, social_facebook, social_line, social_linkedin, work_status 
                                           FROM alumni 
                                           WHERE student_id = ? OR citizen_id = ? LIMIT 1");
            $almStmt->execute([$query, $query]);
            $rawAlm = $almStmt->fetch(PDO::FETCH_ASSOC);

            if ($rawAlm) {
                $fn = trim($rawAlm['first_name'] ?? '');
                $ln = trim($rawAlm['last_name'] ?? '');
                $pfx = !empty($rawAlm['prefix']) ? $rawAlm['prefix'] : 'นาย';
                if (preg_match('/^(นาย|นางสาว|นาง|ดร\.|อาจารย์)(.+)$/u', $fn, $m)) {
                    $pfx = $m[1];
                    $fn = trim($m[2]);
                }
                $gender = ($pfx === 'นาง' || $pfx === 'นางสาว') ? 'female' : 'male';
                $studyType = 'regular';
                if (!empty($rawAlm['program_type']) && stripos($rawAlm['program_type'], 'สมทบ') !== false) {
                    $studyType = 'special';
                }

                $student = [
                    'id' => $rawAlm['id'],
                    'student_id' => $rawAlm['student_id'],
                    'citizen_id' => $rawAlm['citizen_id'] ?? '',
                    'first_name' => $fn,
                    'last_name' => $ln,
                    'firstname' => $fn,
                    'lastname' => $ln,
                    'nickname' => $rawAlm['nickname'] ?? '',
                    'prefix' => $pfx,
                    'title' => $pfx,
                    'gender' => $gender,
                    'major' => $rawAlm['major'] ?? '',
                    'study_type' => $studyType,
                    'graduation_year' => $rawAlm['grad_year'] ?? '',
                    'gpa' => '',
                    'phone' => $rawAlm['contact_phone'] ?? '',
                    'email' => $rawAlm['contact_email'] ?? '',
                    'workplace_address' => $rawAlm['address'] ?? '',
                    'career_field' => $rawAlm['career_field'] ?? '',
                    'work_province' => $rawAlm['work_province'] ?? '',
                    'salary_range' => $rawAlm['salary_range'] ?? '',
                    'work_status' => $rawAlm['work_status'] ?? 'employed',
                    'current_company' => $rawAlm['company'] ?? '',
                    'current_job_title' => $rawAlm['position'] ?? '',
                    'skills' => $rawAlm['skills'] ?? '',
                    'can_mentor' => $rawAlm['can_mentor'] ?? 0,
                    'can_speaker' => $rawAlm['can_speaker'] ?? 0,
                    'mentor_topics' => $rawAlm['mentor_topics'] ?? '',
                    'social_facebook' => $rawAlm['social_facebook'] ?? '',
                    'social_line' => $rawAlm['social_line'] ?? '',
                    'social_linkedin' => $rawAlm['social_linkedin'] ?? ''
                ];
            } elseif ($isAdmin) {
                // ค้นหาจาก students table เฉพาะกรณี Admin
                $stdStmt = $this->pdo->prepare("SELECT id, student_id, first_name, last_name, email, phone, major, program_type, cid 
                                               FROM students 
                                               WHERE student_id = ? OR id = ? LIMIT 1");
                $stdStmt->execute([$query, $query]);
                $rawStd = $stdStmt->fetch(PDO::FETCH_ASSOC);

                if ($rawStd) {
                    $fn = trim($rawStd['first_name'] ?? '');
                    $ln = trim($rawStd['last_name'] ?? '');
                    $prefix = 'นาย';
                    if (preg_match('/^(นาย|นางสาว|นาง|ดร\.|อาจารย์)(.+)$/u', $fn, $m)) {
                        $prefix = $m[1];
                        $fn = trim($m[2]);
                    }

                    $studyType = 'regular';
                    if (!empty($rawStd['program_type']) && (stripos($rawStd['program_type'], 'สมทบ') !== false || stripos($rawStd['program_type'], 'เสาร์') !== false)) {
                        $studyType = 'special';
                    }

                    $gender = ($prefix === 'นาง' || $prefix === 'นางสาว') ? 'female' : 'male';

                    $student = [
                        'id' => null,
                        'student_id' => $rawStd['student_id'],
                        'citizen_id' => $rawStd['cid'] ?? '',
                        'gender' => $gender,
                        'prefix' => $prefix,
                        'first_name' => $fn,
                        'last_name' => $ln,
                        'firstname' => $fn,
                        'lastname' => $ln,
                        'title' => $prefix,
                        'major' => $rawStd['major'] ?? '',
                        'study_type' => $studyType,
                        'graduation_year' => '',
                        'gpa' => '',
                        'phone' => $rawStd['phone'] ?? '',
                        'email' => $rawStd['email'] ?? '',
                        'current_company' => '',
                        'current_job_title' => ''
                    ];
                }
            }

            // ตรวจสอบว่าเคยทำแบบสอบถามไปแล้วหรือยัง
            $alreadySubmitted = false;
            $lastSurvey = null;
            if ($student && !empty($student['student_id'])) {
                $chkStmt = $this->pdo->prepare("SELECT id, created_at, token FROM graduate_surveys WHERE student_id = ? ORDER BY id DESC LIMIT 1");
                $chkStmt->execute([$student['student_id']]);
                $lastSurvey = $chkStmt->fetch(PDO::FETCH_ASSOC);
                if ($lastSurvey) {
                    $alreadySubmitted = true;
                }
            }

            echo json_encode([
                'success' => true,
                'found' => (bool)$student,
                'student' => $student,
                'already_submitted' => $alreadySubmitted,
                'last_survey' => $lastSurvey
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * บันทึกแบบสอบถามภาวะการมีงานทำของบัณฑิต (ตอนที่ 1, 2, 3, 4)
     */
    public function submitGraduateSurvey($data = []) {
        $this->submitSurvey($data);
    }

    public function submitSurvey($data = []) {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
            return;
        }

        try {
            // ตอนที่ 1: ข้อมูลทั่วไป
            $firstName = trim((string)($data['first_name'] ?? ''));
            $lastName  = trim((string)($data['last_name'] ?? ''));
            $gender    = trim((string)($data['gender'] ?? 'male'));
            $studyType = trim((string)($data['study_type'] ?? 'regular'));
            $major     = trim((string)($data['major'] ?? ''));
            $degree    = trim((string)($data['degree'] ?? 'วท.บ.'));
            $curriculumType = trim((string)($data['curriculum_type'] ?? 'ปริญญาตรี 4 ปี'));
            $gpa       = !empty($data['gpa']) ? (float)$data['gpa'] : null;
            $gradYear  = trim((string)($data['graduation_year'] ?? ''));
            $prefix    = trim((string)($data['prefix'] ?? ''));
            $studentId = trim((string)($data['student_id'] ?? '')) ?: null;
            $citizenId = trim((string)($data['citizen_id'] ?? '')) ?: null;
            $alumniId  = !empty($data['alumni_id']) ? (int)$data['alumni_id'] : null;

            if (empty($studentId)) {
                echo json_encode(['success' => false, 'message' => 'ไม่พบรหัสนักศึกษา กรุณาเข้าสู่ระบบและขึ้นทะเบียนศิษย์เก่าก่อนทำแบบสอบถาม']);
                return;
            }

            // ตรวจสอบว่าได้ขึ้นทะเบียนศิษย์เก่าในตาราง alumni แล้วหรือไม่ (ป้องกันบุคคลอื่นตอบโดยไม่ทำการลงทะเบียน)
            $chkAlumni = $this->pdo->prepare("SELECT id FROM alumni WHERE student_id = ? LIMIT 1");
            $chkAlumni->execute([$studentId]);
            $alumniRecord = $chkAlumni->fetch(PDO::FETCH_ASSOC);

            $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
            if (!$alumniRecord && !$isAdmin) {
                echo json_encode([
                    'success' => false, 
                    'message' => 'สงวนสิทธิ์เฉพาะศิษย์เก่าที่ขึ้นทะเบียนแล้วเท่านั้น กรุณาขึ้นทะเบียนและยืนยันตัวตนที่หน้าทำเนียบศิษย์เก่าก่อนทำการตอบแบบสอบถาม'
                ]);
                return;
            }
            if ($alumniRecord && !$alumniId) {
                $alumniId = (int)$alumniRecord['id'];
            }

            if ($firstName === '' || $lastName === '') {
                echo json_encode(['success' => false, 'message' => 'กรุณากรอกชื่อและนามสกุล']);
                return;
            }
            if ($major === '') {
                echo json_encode(['success' => false, 'message' => 'กรุณาเลือกสาขาวิชาที่สำเร็จการศึกษา']);
                return;
            }

            // ข้อมูลสถานที่ทำงานและติดต่อ
            $jobPosition = trim((string)($data['job_position'] ?? ''));
            $jobPositionOther = trim((string)($data['job_position_other'] ?? ''));
            $workplaceName = trim((string)($data['workplace_name'] ?? ''));
            $workplaceAddress = trim((string)($data['workplace_address'] ?? ''));
            $workplacePhone = trim((string)($data['workplace_phone'] ?? ''));
            $workplaceEmail = trim((string)($data['workplace_email'] ?? ''));
            $contactSame = isset($data['contact_address_same']) ? (int)$data['contact_address_same'] : 1;
            $contactAddress = trim((string)($data['contact_address'] ?? ''));
            $contactPhone = trim((string)($data['contact_phone'] ?? ''));
            $contactEmail = trim((string)($data['contact_email'] ?? ''));

            if ($contactSame) {
                if ($contactAddress === '') $contactAddress = $workplaceAddress;
                if ($contactPhone === '') $contactPhone = $workplacePhone;
                if ($contactEmail === '') $contactEmail = $workplaceEmail;
            }

            // ตอนที่ 2: การสมัครงานและการทำงาน
            $appliedJob = trim((string)($data['applied_job'] ?? 'yes'));
            $appliedPlacesCount = trim((string)($data['applied_places_count'] ?? ''));
            $jobSearchDuration = trim((string)($data['job_search_duration'] ?? ''));
            $jobSearchHasProblems = trim((string)($data['job_search_has_problems'] ?? 'no'));
            $jobSearchProblems = isset($data['job_search_problems']) ? json_encode($data['job_search_problems'], JSON_UNESCAPED_UNICODE) : null;
            $jobSearchProblemOther = trim((string)($data['job_search_problem_other'] ?? ''));

            $employmentStatus = trim((string)($data['employment_status'] ?? 'employed'));
            $studyFieldType = trim((string)($data['study_field_type'] ?? ''));
            $studyNewMajor = trim((string)($data['study_new_major'] ?? ''));
            $studyInstitution = trim((string)($data['study_institution'] ?? ''));
            $studyDegreeLevel = trim((string)($data['study_degree_level'] ?? ''));

            $notAppliedReason = trim((string)($data['not_applied_reason'] ?? ''));
            $notAppliedReasonOther = trim((string)($data['not_applied_reason_other'] ?? ''));

            $jobRelevance = trim((string)($data['job_relevance'] ?? 'direct'));
            $jobRelevanceCategory = trim((string)($data['job_relevance_category'] ?? ''));
            $jobRelevanceDetail = trim((string)($data['job_relevance_detail'] ?? ''));

            $jobAcquisitionReasons = isset($data['job_acquisition_reasons']) ? json_encode($data['job_acquisition_reasons'], JSON_UNESCAPED_UNICODE) : null;
            $workplaceType = trim((string)($data['workplace_type'] ?? ''));
            $workplaceTypeOther = trim((string)($data['workplace_type_other'] ?? ''));
            $salaryVsDegree = trim((string)($data['salary_vs_degree'] ?? ''));
            $salaryRange = trim((string)($data['salary_range'] ?? ''));
            $specialSkillsRanked = isset($data['special_skills_ranked']) ? json_encode($data['special_skills_ranked'], JSON_UNESCAPED_UNICODE) : null;

            $workHasProblems = trim((string)($data['work_has_problems'] ?? 'no'));
            $workProblems = isset($data['work_problems']) ? json_encode($data['work_problems'], JSON_UNESCAPED_UNICODE) : null;
            $workProblemOther = trim((string)($data['work_problem_other'] ?? ''));

            // หากเลือก "ไม่ได้ไปสมัครงาน": จัดการสถานะและเคลียร์ข้อมูลที่ไม่เกี่ยวข้อง
            if ($appliedJob === 'no') {
                $appliedPlacesCount = null;
                $jobSearchDuration = null;
                $jobSearchHasProblems = 'no';
                $jobSearchProblems = null;
                $jobSearchProblemOther = null;

                if ($notAppliedReason === 'studying') {
                    $employmentStatus = 'studying';
                } elseif ($notAppliedReason === 'family_business') {
                    $employmentStatus = 'business_owner';
                } elseif (!empty($notAppliedReason)) {
                    $employmentStatus = 'unemployed_searching';
                }

                // หากไม่ได้เลือก "กำลังศึกษาต่อ" ให้เคลียร์ข้อมูลการศึกษาต่อออก ไม่เก็บข้อมูลหลงเหลือ
                if ($notAppliedReason !== 'studying' && $employmentStatus !== 'studying') {
                    $studyNewMajor = null;
                    $studyInstitution = null;
                    $studyDegreeLevel = null;
                }

                // สำหรับผู้ที่ไม่ได้ทำงาน (ศึกษาต่อ / รอสอบ / รอเกณฑ์ทหาร / พักผ่อน) เคลียร์ข้อมูลงานทั้งหมด
                if (in_array($notAppliedReason, ['studying', 'exam_prep', 'military', 'resting', 'other'])) {
                    $jobRelevance = null;
                    $jobRelevanceCategory = null;
                    $jobRelevanceDetail = null;
                    $jobAcquisitionReasons = null;
                    $workplaceType = null;
                    $workplaceTypeOther = null;
                    $salaryVsDegree = null;
                    $workHasProblems = 'no';
                    $workProblems = null;
                    $workProblemOther = null;
                }
            }

            // ถ้าสถานะเป็นว่างงาน / กำลังหางานทำ ให้เคลียร์ข้อมูลการทำงาน
            if (in_array($employmentStatus, ['unemployed', 'unemployed_searching'])) {
                $jobRelevance = null;
                $jobRelevanceCategory = null;
                $jobRelevanceDetail = null;
                $jobAcquisitionReasons = null;
                $workplaceType = null;
                $workplaceTypeOther = null;
                $salaryVsDegree = null;
                $workHasProblems = 'no';
                $workProblems = null;
                $workProblemOther = null;
            }

            // ทางเลือกที่ 1: กรณีทำงานไม่สอดคล้องกับสาขาที่สำเร็จการศึกษา (indirect) -> ข้ามข้อ 12 ถึง 15
            if ($jobRelevance === 'indirect') {
                $jobRelevanceCategory = null;
                $jobAcquisitionReasons = null;
                $workplaceType = null;
                $workplaceTypeOther = null;
                $salaryVsDegree = null;
                $workHasProblems = 'no';
                $workProblems = null;
                $workProblemOther = null;
            }

            // ตอนที่ 3: คำตอบประเมินตนเอง 25 ข้อ (Likert 1-4)
            $answers = $data['answers'] ?? [];
            if (is_string($answers)) {
                $answers = json_decode($answers, true) ?: [];
            }

            if (empty($answers) || !is_array($answers)) {
                echo json_encode(['success' => false, 'message' => 'กรุณาตอบแบบประเมินตนเองตอนที่ 3 ให้ครบถ้วน']);
                return;
            }

            // ดึงคำถามที่ Active พร้อม Category
            $qStmt = $this->pdo->query("SELECT id, category FROM graduate_survey_questions WHERE is_active = 1");
            $activeQuestions = $qStmt->fetchAll(PDO::FETCH_ASSOC);

            $categoryScores = [
                'ด้านคุณธรรมจริยธรรม' => [],
                'ด้านความรู้' => [],
                'ด้านทักษะทางปัญญา' => [],
                'ด้านทักษะความสัมพันธ์ระหว่างบุคคลและความรับผิดชอบ' => [],
                'ด้านทักษะการวิเคราะห์เชิงตัวเลข การสื่อสาร และการใช้เทคโนโลยีสารสนเทศ' => [],
                'ด้านอื่นๆ' => []
            ];

            $allScores = [];
            $validAnswers = [];

            foreach ($activeQuestions as $aq) {
                $qid = (int)$aq['id'];
                $cat = $aq['category'];
                if (!isset($answers[$qid]) || !is_numeric($answers[$qid])) {
                    echo json_encode(['success' => false, 'message' => "กรุณาตอบแบบประเมินตอนที่ 3 ให้ครบทุกข้อ"]);
                    return;
                }
                $score = (int)$answers[$qid];
                if ($score < 1 || $score > 4) {
                    echo json_encode(['success' => false, 'message' => "คะแนนประเมินต้องอยู่ในช่วง 1 ถึง 4"]);
                    return;
                }
                $validAnswers[$qid] = $score;
                $allScores[] = $score;
                if (isset($categoryScores[$cat])) {
                    $categoryScores[$cat][] = $score;
                }
            }

            // คำนวณค่าเฉลี่ยรายด้าน
            $calcAvg = function($arr) {
                return !empty($arr) ? round(array_sum($arr) / count($arr), 2) : 0.00;
            };

            $overallScore = $calcAvg($allScores);
            $scoreEthics = $calcAvg($categoryScores['ด้านคุณธรรมจริยธรรม']);
            $scoreKnowledge = $calcAvg($categoryScores['ด้านความรู้']);
            $scoreIntellectual = $calcAvg($categoryScores['ด้านทักษะทางปัญญา']);
            $scoreInterpersonal = $calcAvg($categoryScores['ด้านทักษะความสัมพันธ์ระหว่างบุคคลและความรับผิดชอบ']);
            $scoreItNumerical = $calcAvg($categoryScores['ด้านทักษะการวิเคราะห์เชิงตัวเลข การสื่อสาร และการใช้เทคโนโลยีสารสนเทศ']);
            $scoreOthers = $calcAvg($categoryScores['ด้านอื่นๆ']);

            // ตอนที่ 4: ข้อเสนอแนะ
            $juniorSuggestions = trim((string)($data['junior_suggestions'] ?? ''));
            $facultySuggestions = trim((string)($data['faculty_suggestions'] ?? ''));

            // สร้าง Token และบันทึก
            $token = bin2hex(random_bytes(24));
            $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: '') : ($_SERVER['REMOTE_ADDR'] ?? '');
            $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);

            $this->pdo->beginTransaction();

            $insertSql = "INSERT INTO graduate_surveys (
                token, alumni_id, student_id, citizen_id, prefix, first_name, last_name, gender, study_type,
                major, degree, curriculum_type, gpa, graduation_year, job_position, job_position_other,
                workplace_name, workplace_address, workplace_phone, workplace_email,
                contact_address_same, contact_address, contact_phone, contact_email,
                applied_job, applied_places_count, job_search_duration, job_search_has_problems,
                job_search_problems, job_search_problem_other, employment_status, study_field_type,
                study_new_major, study_institution, study_degree_level, job_relevance, job_relevance_category,
                job_relevance_detail, job_acquisition_reasons, workplace_type, workplace_type_other,
                salary_vs_degree, salary_range, special_skills_ranked, work_has_problems,
                work_problems, work_problem_other, overall_score, score_ethics, score_knowledge,
                score_intellectual, score_interpersonal, score_it_numerical, score_others,
                junior_suggestions, faculty_suggestions, ip_address, user_agent
            ) VALUES (
                ?, ?, ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?, ?,
                ?, ?, ?, ?,
                ?, ?, ?, ?
            )";

            $stmt = $this->pdo->prepare($insertSql);
            $stmt->execute([
                $token, $alumniId, $studentId, $citizenId, $prefix, $firstName, $lastName, $gender, $studyType,
                $major, $degree, $curriculumType, $gpa, $gradYear, $jobPosition, $jobPositionOther,
                $workplaceName, $workplaceAddress, $workplacePhone, $workplaceEmail,
                $contactSame, $contactAddress, $contactPhone, $contactEmail,
                $appliedJob, $appliedPlacesCount, $jobSearchDuration, $jobSearchHasProblems,
                $jobSearchProblems, $jobSearchProblemOther, $employmentStatus, $studyFieldType,
                $studyNewMajor, $studyInstitution, $studyDegreeLevel, $jobRelevance, $jobRelevanceCategory,
                $jobRelevanceDetail, $jobAcquisitionReasons, $workplaceType, $workplaceTypeOther,
                $salaryVsDegree, $salaryRange, $specialSkillsRanked, $workHasProblems,
                $workProblems, $workProblemOther, $overallScore, $scoreEthics, $scoreKnowledge,
                $scoreIntellectual, $scoreInterpersonal, $scoreItNumerical, $scoreOthers,
                $juniorSuggestions, $facultySuggestions, $ip, $ua
            ]);

            $surveyId = (int)$this->pdo->lastInsertId();

            // บันทึกคำตอบตอนที่ 3
            $ansStmt = $this->pdo->prepare("INSERT INTO graduate_survey_answers (survey_id, question_id, score) VALUES (?, ?, ?)");
            foreach ($validAnswers as $qid => $sc) {
                $ansStmt->execute([$surveyId, $qid, $sc]);
            }

            // ========================================================
            // DUAL-SYNC TO ALUMNI TABLE (ขึ้นทะเบียน / อัปเดตทำเนียบศิษย์เก่าอัตโนมัติ)
            // ========================================================
            $nickname       = trim((string)($data['nickname'] ?? ''));
            $workProvince   = trim((string)($data['work_province'] ?? ''));
            $careerField    = trim((string)($data['career_field'] ?? ''));
            $socialFb       = trim((string)($data['social_facebook'] ?? ''));
            $socialLine     = trim((string)($data['social_line'] ?? ''));
            $socialLinkedin = trim((string)($data['social_linkedin'] ?? ''));
            $skills         = trim((string)($data['skills'] ?? ''));
            $canMentor      = !empty($data['can_mentor']) ? 1 : 0;
            $canSpeaker     = !empty($data['can_speaker']) ? 1 : 0;
            $mentorTopics   = trim((string)($data['mentor_topics'] ?? ''));

            // แมปสถานะการทำงานให้ตรงกับ enum ของ alumni
            $alumniWorkStatus = 'employed';
            if ($employmentStatus === 'studying') {
                $alumniWorkStatus = 'study';
            } elseif ($employmentStatus === 'unemployed_searching' || $employmentStatus === 'unemployed_not_searching' || $employmentStatus === 'unemployed') {
                $alumniWorkStatus = 'looking';
            } elseif ($employmentStatus === 'business_owner') {
                $alumniWorkStatus = 'business';
            } elseif ($employmentStatus === 'freelance') {
                $alumniWorkStatus = 'freelance';
            }

            $finalPosition = $jobPosition ?: $jobPositionOther;

            // ตรวจสอบว่ามีข้อมูลใน alumni เดิมหรือไม่
            $targetAlumniId = null;
            if ($alumniId) {
                $chkA = $this->pdo->prepare("SELECT id FROM alumni WHERE id = ? LIMIT 1");
                $chkA->execute([$alumniId]);
                $targetAlumniId = $chkA->fetchColumn();
            }
            if (!$targetAlumniId && $studentId) {
                $chkA = $this->pdo->prepare("SELECT id FROM alumni WHERE student_id = ? LIMIT 1");
                $chkA->execute([$studentId]);
                $targetAlumniId = $chkA->fetchColumn();
            }
            if (!$targetAlumniId && $citizenId) {
                $chkA = $this->pdo->prepare("SELECT id FROM alumni WHERE citizen_id = ? LIMIT 1");
                $chkA->execute([$citizenId]);
                $targetAlumniId = $chkA->fetchColumn();
            }

            if ($targetAlumniId) {
                $upAlumni = $this->pdo->prepare("UPDATE alumni SET
                    prefix = COALESCE(NULLIF(?, ''), prefix),
                    first_name = COALESCE(NULLIF(?, ''), first_name),
                    last_name = COALESCE(NULLIF(?, ''), last_name),
                    nickname = COALESCE(NULLIF(?, ''), nickname),
                    major = COALESCE(NULLIF(?, ''), major),
                    grad_year = COALESCE(NULLIF(?, ''), grad_year),
                    citizen_id = COALESCE(NULLIF(?, ''), citizen_id),
                    work_status = ?,
                    company = ?,
                    position = ?,
                    work_province = COALESCE(NULLIF(?, ''), work_province),
                    salary_range = COALESCE(NULLIF(?, ''), salary_range),
                    career_field = COALESCE(NULLIF(?, ''), career_field),
                    contact_phone = COALESCE(NULLIF(?, ''), contact_phone),
                    contact_email = COALESCE(NULLIF(?, ''), contact_email),
                    social_facebook = COALESCE(NULLIF(?, ''), social_facebook),
                    social_line = COALESCE(NULLIF(?, ''), social_line),
                    social_linkedin = COALESCE(NULLIF(?, ''), social_linkedin),
                    skills = COALESCE(NULLIF(?, ''), skills),
                    can_mentor = ?,
                    can_speaker = ?,
                    mentor_topics = COALESCE(NULLIF(?, ''), mentor_topics),
                    updated_at = NOW()
                    WHERE id = ?");
                $upAlumni->execute([
                    $prefix, $firstName, $lastName, $nickname, $major, $gradYear, $citizenId,
                    $alumniWorkStatus, $workplaceName, $finalPosition, $workProvince, $salaryRange,
                    $careerField, $contactPhone, $contactEmail, $socialFb, $socialLine, $socialLinkedin,
                    $skills, $canMentor, $canSpeaker, $mentorTopics, (int)$targetAlumniId
                ]);
                $alumniId = (int)$targetAlumniId;
            } elseif ($studentId || $citizenId) {
                $insAlumni = $this->pdo->prepare("INSERT INTO alumni (
                    student_id, citizen_id, prefix, first_name, last_name, nickname,
                    major, grad_year, work_status, company, position, work_province,
                    salary_range, career_field, contact_phone, contact_email,
                    social_facebook, social_line, social_linkedin, skills,
                    can_mentor, can_speaker, mentor_topics, is_public, is_verified, created_at
                ) VALUES (
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, ?,
                    ?, ?, ?, 1, 1, NOW()
                )");
                $insAlumni->execute([
                    $studentId, $citizenId, $prefix, $firstName, $lastName, $nickname,
                    $major, $gradYear, $alumniWorkStatus, $workplaceName, $finalPosition, $workProvince,
                    $salaryRange, $careerField, $contactPhone, $contactEmail,
                    $socialFb, $socialLine, $socialLinkedin, $skills,
                    $canMentor, $canSpeaker, $mentorTopics
                ]);
                $alumniId = (int)$this->pdo->lastInsertId();
            }

            $this->pdo->commit();

            echo json_encode([
                'success' => true,
                'message' => 'ขึ้นทะเบียนศิษย์เก่าและบันทึกแบบสอบถามเรียบร้อยแล้ว ขอขอบพระคุณอย่างสูงครับ',
                'token' => $token,
                'survey_id' => $surveyId,
                'alumni_id' => $alumniId
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการบันทึก: ' . $e->getMessage()]);
        }
    }

    private function requireAdmin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized: Admin access required.']);
            exit;
        }
    }

    /**
     * สรุปสถิติสำหรับผู้บริหารและอาจารย์ผู้รับผิดชอบหลักสูตร (Admin Analytics)
     */
    public function adminGetGraduateSurveyStats($data = []) {
        $this->requireAdmin();
        $this->adminGetStats($data);
    }

    public function adminGetStats($data = []) {
        $this->requireAdmin();
        try {
            $year = trim((string)($data['year'] ?? ''));
            $major = trim((string)($data['major'] ?? ''));

            $where = [];
            $params = [];
            if ($year !== '') {
                $where[] = "graduation_year = ?";
                $params[] = $year;
            }
            if ($major !== '') {
                $where[] = "major = ?";
                $params[] = $major;
            }
            $whereClause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

            // 1. ภาพรวมจำนวนผู้ตอบ
            $totalStmt = $this->pdo->prepare("SELECT COUNT(*) FROM graduate_surveys $whereClause");
            $totalStmt->execute($params);
            $total = (int)$totalStmt->fetchColumn();

            // 2. ภาวะการมีงานทำ (มีงานทำ / ว่างงาน / ศึกษาต่อ)
            $empStmt = $this->pdo->prepare("SELECT employment_status, COUNT(*) as count FROM graduate_surveys $whereClause GROUP BY employment_status");
            $empStmt->execute($params);
            $empStatusData = $empStmt->fetchAll(PDO::FETCH_KEY_PAIR);

            $employedCount = $empStatusData['employed'] ?? 0;
            $unemployedCount = $empStatusData['unemployed_searching'] ?? 0;
            $studyingCount = $empStatusData['studying'] ?? 0;

            $employedPct = $total > 0 ? round(($employedCount / $total) * 100, 1) : 0;
            $unemployedPct = $total > 0 ? round(($unemployedCount / $total) * 100, 1) : 0;
            $studyingPct = $total > 0 ? round(($studyingCount / $total) * 100, 1) : 0;

            // 3. ความตรงสายของงาน (ตรงสาย vs ไม่ตรงสาย)
            $relStmt = $this->pdo->prepare("SELECT job_relevance, COUNT(*) as count FROM graduate_surveys $whereClause AND employment_status = 'employed' GROUP BY job_relevance");
            $relStmt->execute($params);
            $relData = $relStmt->fetchAll(PDO::FETCH_KEY_PAIR);
            $directCount = $relData['direct'] ?? 0;
            $indirectCount = $relData['indirect'] ?? 0;
            $directPct = $employedCount > 0 ? round(($directCount / $employedCount) * 100, 1) : 0;

            // 4. สัดส่วนประเภทหน่วยงาน (ราชการ vs เอกชน vs กิจการส่วนตัว)
            $wpStmt = $this->pdo->prepare("SELECT workplace_type, COUNT(*) as count FROM graduate_surveys $whereClause AND employment_status = 'employed' GROUP BY workplace_type");
            $wpStmt->execute($params);
            $wpData = $wpStmt->fetchAll(PDO::FETCH_KEY_PAIR);

            // 5. สัดส่วนช่วงรายได้
            $salStmt = $this->pdo->prepare("SELECT salary_range, COUNT(*) as count FROM graduate_surveys $whereClause AND employment_status = 'employed' GROUP BY salary_range");
            $salStmt->execute($params);
            $salaryData = $salStmt->fetchAll(PDO::FETCH_KEY_PAIR);

            // 6. คะแนนประเมินตนเองเฉลี่ยรายด้าน (Likert Scale 4 ระดับ)
            $scoreStmt = $this->pdo->prepare("SELECT 
                AVG(overall_score) as avg_overall,
                AVG(score_ethics) as avg_ethics,
                AVG(score_knowledge) as avg_knowledge,
                AVG(score_intellectual) as avg_intellectual,
                AVG(score_interpersonal) as avg_interpersonal,
                AVG(score_it_numerical) as avg_it,
                AVG(score_others) as avg_others
                FROM graduate_surveys $whereClause");
            $scoreStmt->execute($params);
            $scores = $scoreStmt->fetch(PDO::FETCH_ASSOC);

            // 7. รายการปีการศึกษาและสาขาวิชาที่มีในฐานข้อมูล
            $years = $this->pdo->query("SELECT DISTINCT graduation_year FROM graduate_surveys WHERE graduation_year IS NOT NULL AND graduation_year != '' ORDER BY graduation_year DESC")->fetchAll(PDO::FETCH_COLUMN);
            $majors = $this->pdo->query("SELECT DISTINCT major FROM graduate_surveys WHERE major IS NOT NULL AND major != '' ORDER BY major ASC")->fetchAll(PDO::FETCH_COLUMN);

            echo json_encode([
                'success' => true,
                'total' => $total,
                'employed_count' => $employedCount,
                'employed_pct' => $employedPct,
                'unemployed_count' => $unemployedCount,
                'unemployed_pct' => $unemployedPct,
                'studying_count' => $studyingCount,
                'studying_pct' => $studyingPct,
                'direct_count' => $directCount,
                'direct_pct' => $directPct,
                'indirect_count' => $indirectCount,
                'workplace_types' => $wpData,
                'salary_ranges' => $salaryData,
                'scores' => [
                    'overall' => round((float)($scores['avg_overall'] ?? 0), 2),
                    'ethics' => round((float)($scores['avg_ethics'] ?? 0), 2),
                    'knowledge' => round((float)($scores['avg_knowledge'] ?? 0), 2),
                    'intellectual' => round((float)($scores['avg_intellectual'] ?? 0), 2),
                    'interpersonal' => round((float)($scores['avg_interpersonal'] ?? 0), 2),
                    'it_numerical' => round((float)($scores['avg_it'] ?? 0), 2),
                    'others' => round((float)($scores['avg_others'] ?? 0), 2),
                ],
                'available_years' => $years,
                'available_majors' => $majors
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * ดึงรายการแบบสอบถามพร้อมตัวกรองและแบ่งหน้า (Admin List)
     */
    public function adminGetGraduateSurveys($data = []) {
        $this->requireAdmin();
        $this->adminGetSurveys($data);
    }

    public function adminGetSurveys($data = []) {
        $this->requireAdmin();
        try {
            $year = trim((string)($data['year'] ?? ''));
            $major = trim((string)($data['major'] ?? ''));
            $status = trim((string)($data['status'] ?? ''));
            $search = trim((string)($data['search'] ?? ''));
            $page = max(1, (int)($data['page'] ?? 1));
            $limit = max(1, min(100, (int)($data['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $where = [];
            $params = [];
            if ($year !== '') {
                $where[] = "graduation_year = ?";
                $params[] = $year;
            }
            if ($major !== '') {
                $where[] = "major = ?";
                $params[] = $major;
            }
            if ($status !== '') {
                $where[] = "employment_status = ?";
                $params[] = $status;
            }
            if ($search !== '') {
                $where[] = "(first_name LIKE ? OR last_name LIKE ? OR student_id LIKE ? OR workplace_name LIKE ?)";
                $like = "%$search%";
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
                $params[] = $like;
            }

            $whereSql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

            // นับจำนวนทั้งหมด
            $cntStmt = $this->pdo->prepare("SELECT COUNT(*) FROM graduate_surveys $whereSql");
            $cntStmt->execute($params);
            $totalRows = (int)$cntStmt->fetchColumn();

            // ดึงข้อมูล
            $sql = "SELECT id, token, student_id, prefix, first_name, last_name, gender, major, degree, 
                           curriculum_type, gpa, graduation_year, employment_status, job_position, 
                           workplace_name, workplace_type, salary_range, job_relevance, overall_score, created_at 
                    FROM graduate_surveys 
                    $whereSql 
                    ORDER BY id DESC LIMIT $limit OFFSET $offset";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'data' => $rows,
                'total' => $totalRows,
                'page' => $page,
                'total_pages' => ceil($totalRows / $limit)
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * ดึงรายละเอียดแบบสอบถามของบัณฑิตรายบุคคล (Admin Detail View)
     */
    public function adminGetGraduateSurveyDetail($data = []) {
        $this->requireAdmin();
        $this->adminGetDetail($data);
    }

    public function adminGetDetail($data = []) {
        $this->requireAdmin();
        $id = (int)($data['id'] ?? $_POST['id'] ?? $_GET['id'] ?? $_REQUEST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            return;
        }

        try {
            $stmt = $this->pdo->prepare("SELECT * FROM graduate_surveys WHERE id = ?");
            $stmt->execute([$id]);
            $survey = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$survey) {
                echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลแบบสอบถาม']);
                return;
            }

            // ถอดรหัส JSON fields
            $survey['job_search_problems'] = json_decode($survey['job_search_problems'] ?? '[]', true);
            $survey['job_acquisition_reasons'] = json_decode($survey['job_acquisition_reasons'] ?? '[]', true);
            $survey['special_skills_ranked'] = json_decode($survey['special_skills_ranked'] ?? '[]', true);
            $survey['work_problems'] = json_decode($survey['work_problems'] ?? '[]', true);

            // ดึงคำตอบรายข้อตอนที่ 3
            $ansStmt = $this->pdo->prepare("SELECT q.id, q.category, q.question_text, q.order_num, a.score 
                                           FROM graduate_survey_answers a 
                                           JOIN graduate_survey_questions q ON a.question_id = q.id 
                                           WHERE a.survey_id = ? 
                                           ORDER BY q.order_num ASC, q.id ASC");
            $ansStmt->execute([$id]);
            $survey['answers'] = $ansStmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'success' => true,
                'data' => $survey
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * ลบรายการแบบสอบถาม (Admin Only)
     */
    public function adminDeleteGraduateSurvey($data = []) {
        $this->requireAdmin();
        $this->adminDeleteSurvey($data);
    }

    public function adminDeleteSurvey($data = []) {
        $this->requireAdmin();
        $id = (int)($data['id'] ?? $_POST['id'] ?? $_GET['id'] ?? $_REQUEST['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            return;
        }

        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare("DELETE FROM graduate_survey_answers WHERE survey_id = ?")->execute([$id]);
            $this->pdo->prepare("DELETE FROM graduate_surveys WHERE id = ?")->execute([$id]);
            $this->pdo->commit();

            echo json_encode(['success' => true, 'message' => 'ลบข้อมูลแบบสอบถามเรียบร้อย']);
        } catch (Exception $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}

<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * config/graduate_survey_db.php
 * โครงสร้างฐานข้อมูลสำหรับ "แบบสอบถามเพื่อติดตามภาวะการมีงานทำของบัณฑิต"
 * คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
 */

function ensureGraduateSurveyTables(PDO $pdo) {
    static $ensured = false;
    if ($ensured) return;

    // 1. ตารางแบบประเมินตอนที่ 3 (คำถามเกณฑ์คุณลักษณะ 25 ข้อ)
    $pdo->exec("CREATE TABLE IF NOT EXISTS graduate_survey_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category VARCHAR(150) NOT NULL,
        question_text VARCHAR(500) NOT NULL,
        description VARCHAR(500) NULL,
        order_num INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_cat (category),
        INDEX idx_order (order_num),
        INDEX idx_act (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // 2. ตารางหลักเก็บผลการสำรวจภาวะการมีงานทำของบัณฑิต
    $pdo->exec("CREATE TABLE IF NOT EXISTS graduate_surveys (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token VARCHAR(64) UNIQUE NOT NULL,
        alumni_id INT NULL,
        student_id VARCHAR(20) NULL,
        citizen_id VARCHAR(20) NULL,
        
        -- ตอนที่ 1: ข้อมูลทั่วไปของบัณฑิต
        prefix VARCHAR(20) NULL,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        gender ENUM('male', 'female', 'other') NOT NULL,
        study_type ENUM('regular', 'special') NOT NULL DEFAULT 'regular',
        major VARCHAR(150) NOT NULL,
        degree VARCHAR(50) NOT NULL,
        curriculum_type VARCHAR(50) NOT NULL,
        gpa DECIMAL(3,2) NULL,
        graduation_year VARCHAR(10) NULL,
        job_position VARCHAR(150) NULL,
        job_position_other VARCHAR(200) NULL,
        workplace_name VARCHAR(255) NULL,
        workplace_address TEXT NULL,
        workplace_phone VARCHAR(50) NULL,
        workplace_email VARCHAR(150) NULL,
        contact_address_same TINYINT(1) DEFAULT 1,
        contact_address TEXT NULL,
        contact_phone VARCHAR(50) NULL,
        contact_email VARCHAR(150) NULL,

        -- ตอนที่ 2: การสมัครงานและการทำงาน
        applied_job ENUM('yes', 'no') NOT NULL DEFAULT 'yes',
        applied_places_count VARCHAR(50) NULL,
        job_search_duration VARCHAR(50) NULL,
        job_search_has_problems ENUM('no', 'yes') DEFAULT 'no',
        job_search_problems JSON NULL,
        job_search_problem_other TEXT NULL,
        employment_status ENUM('employed', 'unemployed_searching', 'studying') NOT NULL,
        study_field_type VARCHAR(50) NULL,
        study_new_major VARCHAR(150) NULL,
        study_institution VARCHAR(200) NULL,
        study_degree_level VARCHAR(100) NULL,
        job_relevance ENUM('direct', 'indirect') NULL,
        job_relevance_category VARCHAR(100) NULL,
        job_relevance_detail TEXT NULL,
        job_acquisition_reasons JSON NULL,
        workplace_type ENUM('gov_state', 'private', 'freelance_business') NULL,
        workplace_type_other VARCHAR(150) NULL,
        salary_vs_degree ENUM('match', 'higher', 'lower') NULL,
        salary_range VARCHAR(50) NULL,
        special_skills_ranked JSON NULL,
        work_has_problems ENUM('no', 'yes') DEFAULT 'no',
        work_problems JSON NULL,
        work_problem_other TEXT NULL,

        -- คะแนนสรุปผลการประเมินตนเอง (เฉลี่ยภาพรวม และเฉลี่ยรายด้าน)
        overall_score DECIMAL(3,2) DEFAULT 0.00,
        score_ethics DECIMAL(3,2) DEFAULT 0.00,
        score_knowledge DECIMAL(3,2) DEFAULT 0.00,
        score_intellectual DECIMAL(3,2) DEFAULT 0.00,
        score_interpersonal DECIMAL(3,2) DEFAULT 0.00,
        score_it_numerical DECIMAL(3,2) DEFAULT 0.00,
        score_others DECIMAL(3,2) DEFAULT 0.00,

        -- ตอนที่ 4: ข้อเสนอแนะ
        junior_suggestions TEXT NULL,
        faculty_suggestions TEXT NULL,

        -- บันทึกเครือข่าย & วันที่
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

        INDEX idx_std (student_id),
        INDEX idx_major (major),
        INDEX idx_emp (employment_status),
        INDEX idx_year (graduation_year),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // 3. ตารางคำตอบแบบประเมินตอนที่ 3 (คะแนนรายข้อ 1-4)
    $pdo->exec("CREATE TABLE IF NOT EXISTS graduate_survey_answers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        survey_id INT NOT NULL,
        question_id INT NOT NULL,
        score TINYINT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_survey_question (survey_id, question_id),
        INDEX idx_survey (survey_id),
        INDEX idx_q (question_id),
        INDEX idx_score (score)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // 4. Seeding คำถามเริ่มต้น 25 ข้อ หากยังไม่มีข้อมูล
    seedGraduateSurveyQuestions($pdo);

    $ensured = true;
}

function seedGraduateSurveyQuestions(PDO $pdo) {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM graduate_survey_questions")->fetchColumn();
    if ($count > 0) return;

    $questions = [
        // 1. ด้านคุณธรรมจริยธรรม (5 ข้อ)
        ['category' => 'ด้านคุณธรรมจริยธรรม', 'question_text' => 'มีความซื่อสัตย์', 'order_num' => 10],
        ['category' => 'ด้านคุณธรรมจริยธรรม', 'question_text' => 'มีความเสียสละ', 'order_num' => 20],
        ['category' => 'ด้านคุณธรรมจริยธรรม', 'question_text' => 'มีความขยัน อดทน', 'order_num' => 30],
        ['category' => 'ด้านคุณธรรมจริยธรรม', 'question_text' => 'มีความรับผิดชอบ', 'order_num' => 40],
        ['category' => 'ด้านคุณธรรมจริยธรรม', 'question_text' => 'ตรงต่อเวลา', 'order_num' => 50],

        // 2. ด้านความรู้ (4 ข้อ)
        ['category' => 'ด้านความรู้', 'question_text' => 'ความคิดริเริ่มสร้างสรรค์', 'order_num' => 60],
        ['category' => 'ด้านความรู้', 'question_text' => 'ความรู้ความสามารถในสาขาวิชาเอก', 'order_num' => 70],
        ['category' => 'ด้านความรู้', 'question_text' => 'มีความเป็นผู้ใฝ่รู้และสามารถแสวงหาความรู้', 'order_num' => 80],
        ['category' => 'ด้านความรู้', 'question_text' => 'ความละเอียดรอบคอบในการปฏิบัติงาน', 'order_num' => 90],

        // 3. ด้านทักษะทางปัญญา (4 ข้อ)
        ['category' => 'ด้านทักษะทางปัญญา', 'question_text' => 'มีความสามารถในการคิดวิเคราะห์เชิงเหตุผล', 'order_num' => 100],
        ['category' => 'ด้านทักษะทางปัญญา', 'question_text' => 'มีความสามารถในการนำความรู้ไปประยุกต์', 'order_num' => 110],
        ['category' => 'ด้านทักษะทางปัญญา', 'question_text' => 'การวางแผนการปฏิบัติงาน', 'order_num' => 120],
        ['category' => 'ด้านทักษะทางปัญญา', 'question_text' => 'การตัดสินใจในการทำงาน', 'order_num' => 130],

        // 4. ด้านทักษะความสัมพันธ์ระหว่างบุคคลและความรับผิดชอบ (4 ข้อ)
        ['category' => 'ด้านทักษะความสัมพันธ์ระหว่างบุคคลและความรับผิดชอบ', 'question_text' => 'มีมนุษยสัมพันธ์และมีความสามารถทำงานกับผู้อื่น', 'order_num' => 140],
        ['category' => 'ด้านทักษะความสัมพันธ์ระหว่างบุคคลและความรับผิดชอบ', 'question_text' => 'บุคลิกภาพและการแต่งกาย', 'order_num' => 150],
        ['category' => 'ด้านทักษะความสัมพันธ์ระหว่างบุคคลและความรับผิดชอบ', 'question_text' => 'การปรับตัวเข้ากับคนอื่น', 'order_num' => 160],
        ['category' => 'ด้านทักษะความสัมพันธ์ระหว่างบุคคลและความรับผิดชอบ', 'question_text' => 'ความเป็นผู้นำและผู้ตามที่ดี', 'order_num' => 170],

        // 5. ด้านทักษะการวิเคราะห์เชิงตัวเลข การสื่อสาร และการใช้เทคโนโลยีสารสนเทศ (4 ข้อ)
        ['category' => 'ด้านทักษะการวิเคราะห์เชิงตัวเลข การสื่อสาร และการใช้เทคโนโลยีสารสนเทศ', 'question_text' => 'ความสามารถด้านภาษาต่างประเทศ', 'order_num' => 180],
        ['category' => 'ด้านทักษะการวิเคราะห์เชิงตัวเลข การสื่อสาร และการใช้เทคโนโลยีสารสนเทศ', 'question_text' => 'ความสามารถในการใช้คอมพิวเตอร์', 'order_num' => 190],
        ['category' => 'ด้านทักษะการวิเคราะห์เชิงตัวเลข การสื่อสาร และการใช้เทคโนโลยีสารสนเทศ', 'question_text' => 'ความสามารถในการใช้ภาษาไทยในการสื่อสาร', 'order_num' => 200],
        ['category' => 'ด้านทักษะการวิเคราะห์เชิงตัวเลข การสื่อสาร และการใช้เทคโนโลยีสารสนเทศ', 'question_text' => 'ความสามารถในการใช้เทคโนโลยีต่างๆ มาปรับปรุงงานให้ดีขึ้น เช่น รวบรวมประมวลผลและวิเคราะห์ผล เป็นต้น', 'order_num' => 210],

        // 6. ด้านอื่นๆ (4 ข้อ)
        ['category' => 'ด้านอื่นๆ', 'question_text' => 'ผลการเรียน (เกรดเฉลี่ย)', 'order_num' => 220],
        ['category' => 'ด้านอื่นๆ', 'question_text' => 'การทำกิจกรรมระหว่างเรียน', 'order_num' => 230],
        ['category' => 'ด้านอื่นๆ', 'question_text' => 'การฝึกประสบการณ์วิชาชีพ', 'order_num' => 240],
        ['category' => 'ด้านอื่นๆ', 'question_text' => 'การเป็นบัณฑิตจบจากมหาวิทยาลัยราชภัฏ', 'order_num' => 250],
    ];

    $stmt = $pdo->prepare("INSERT INTO graduate_survey_questions (category, question_text, order_num, is_active) VALUES (?, ?, ?, 1)");
    foreach ($questions as $q) {
        $stmt->execute([$q['category'], $q['question_text'], $q['order_num']]);
    }
}

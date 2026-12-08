<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * config/employer_survey_db.php
 * ตัวช่วยสร้างตารางฐานข้อมูลและข้อคำถามมาตรฐานสำหรับระบบประเมินความพึงพอใจของผู้ใช้บัณฑิต
 * คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
 */

function ensureEmployerSurveyTables(PDO $pdo) {
    static $ensured = false;
    if ($ensured) return;

    $pdo->exec("CREATE TABLE IF NOT EXISTS employer_survey_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        category VARCHAR(150) NOT NULL,
        question_text VARCHAR(500) NOT NULL,
        description VARCHAR(500) NULL,
        order_num INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_category (category),
        INDEX idx_order (order_num),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS employer_surveys (
        id INT AUTO_INCREMENT PRIMARY KEY,
        token VARCHAR(64) UNIQUE NOT NULL,
        alumni_id INT NULL,
        student_id VARCHAR(20) NULL,
        alumni_name VARCHAR(200) NULL,
        alumni_major VARCHAR(150) NULL,
        company_name VARCHAR(255) NOT NULL,
        company_province VARCHAR(100) NULL,
        evaluator_name VARCHAR(150) NOT NULL,
        evaluator_position VARCHAR(150) NULL,
        evaluator_email VARCHAR(150) NULL,
        evaluator_phone VARCHAR(50) NULL,
        work_duration VARCHAR(80) NULL,
        overall_score DECIMAL(3,2) DEFAULT 0.00,
        strengths TEXT NULL,
        improvements TEXT NULL,
        willing_to_hire_again VARCHAR(100) NULL,
        coop_interest TINYINT(1) DEFAULT 0,
        feedback TEXT NULL,
        ip_address VARCHAR(45) NULL,
        user_agent VARCHAR(255) NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_company (company_name),
        INDEX idx_student (student_id),
        INDEX idx_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Ensure columns exist if table was created in an earlier migration
    try {
        $colCheck = $pdo->query("SHOW COLUMNS FROM employer_surveys LIKE 'willing_to_hire_again'")->fetch();
        if (!$colCheck) {
            $pdo->exec("ALTER TABLE employer_surveys ADD COLUMN willing_to_hire_again VARCHAR(100) NULL AFTER improvements");
            $pdo->exec("ALTER TABLE employer_surveys ADD COLUMN coop_interest TINYINT(1) DEFAULT 0 AFTER willing_to_hire_again");
        }
    } catch (Exception $e) {
        // Safe ignore
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS employer_survey_answers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        survey_id INT NOT NULL,
        question_id INT NOT NULL,
        score TINYINT NOT NULL,
        comment VARCHAR(500) NULL,
        INDEX idx_survey (survey_id),
        INDEX idx_question (question_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    // Check if questions need seeding
    $count = (int)$pdo->query("SELECT COUNT(*) FROM employer_survey_questions")->fetchColumn();
    if ($count === 0) {
        seedDefaultEmployerQuestions($pdo);
    }

    $ensured = true;
}

function seedDefaultEmployerQuestions(PDO $pdo, bool $truncateFirst = false) {
    if ($truncateFirst) {
        $pdo->exec("DELETE FROM employer_survey_questions");
        $pdo->exec("ALTER TABLE employer_survey_questions AUTO_INCREMENT = 1");
    }

    $defaultQuestions = [
        // Category 1: Hard Skills & Technical Competencies
        [
            'category' => 'ด้านความรู้และทักษะวิชาชีพดิจิทัล (Hard Skills)',
            'question_text' => 'ความรู้ความสามารถพื้นฐานและทักษะเฉพาะทางในสาขาวิชาชีพดิจิทัล',
            'description' => 'มีความรู้ความเข้าใจในศาสตร์สาขาวิชา สามารถนำมาประยุกต์ในการทำงานได้อย่างถูกต้อง',
            'order_num' => 1
        ],
        [
            'category' => 'ด้านความรู้และทักษะวิชาชีพดิจิทัล (Hard Skills)',
            'question_text' => 'ความสามารถในการนำเครื่องมือ เทคโนโลยีสมัยใหม่ และซอฟต์แวร์มาใช้ปฏิบัติงาน',
            'description' => 'ใช้เครื่องมือ แพลตฟอร์ม และเทคโนโลยีดิจิทัลที่ทันสมัยในการทำงานได้อย่างคล่องแคล่ว',
            'order_num' => 2
        ],
        [
            'category' => 'ด้านความรู้และทักษะวิชาชีพดิจิทัล (Hard Skills)',
            'question_text' => 'คุณภาพ ความถูกต้องแม่นยำ และความสมบูรณ์ของผลงานตามมาตรฐานวิชาชีพ',
            'description' => 'ผลงานมีความละเอียดรอบคอบ เป็นไปตามข้อกำหนด และตรงตามเป้าหมายขององค์กร',
            'order_num' => 3
        ],
        [
            'category' => 'ด้านความรู้และทักษะวิชาชีพดิจิทัล (Hard Skills)',
            'question_text' => 'ความสามารถในการคิดวิเคราะห์และแก้ปัญหาเชิงเทคนิคได้อย่างเป็นระบบ',
            'description' => 'สามารถวิเคราะห์หาสาเหตุของปัญหา วางแผน และเลือกใช้วิธีการแก้ไขปัญหาที่เหมาะสม',
            'order_num' => 4
        ],

        // Category 2: Soft Skills & Workplace Attributes
        [
            'category' => 'ด้านทักษะทางอารมณ์และสังคม (Soft Skills)',
            'question_text' => 'ทักษะการสื่อสาร การนำเสนอผลงาน และการประสานงานอย่างมีประสิทธิภาพ',
            'description' => 'สามารถสื่อสาร ถ่ายทอดความคิด และนำเสนองานได้อย่างชัดเจนและเข้าใจง่าย',
            'order_num' => 5
        ],
        [
            'category' => 'ด้านทักษะทางอารมณ์และสังคม (Soft Skills)',
            'question_text' => 'การทำงานร่วมกับผู้อื่นและการปรับตัวเข้ากับทีมงานและวัฒนธรรมองค์กร',
            'description' => 'มีมนุษยสัมพันธ์ดี ร่วมมือกับผู้อื่นได้ดี มีจิตบริการ และเคารพความหลากหลาย',
            'order_num' => 6
        ],
        [
            'category' => 'ด้านทักษะทางอารมณ์และสังคม (Soft Skills)',
            'question_text' => 'ความคิดริสร้างสรรค์และการนำเสนอนวัตกรรมหรือแนวทางปรับปรุงงานใหม่ๆ',
            'description' => 'กล้าคิดสิ่งใหม่ นำเสนอไอเดียเชิงสร้างสรรค์เพื่อเพิ่มประสิทธิภาพการทำงาน',
            'order_num' => 7
        ],
        [
            'category' => 'ด้านทักษะทางอารมณ์และสังคม (Soft Skills)',
            'question_text' => 'การบริหารจัดการเวลาและการส่งมอบงานได้สำเร็จตามกำหนดเวลา',
            'description' => 'มีความรับผิดชอบต่อกำหนดการ จัดลำดับความสำคัญของงานได้อย่างมีประสิทธิภาพ',
            'order_num' => 8
        ],

        // Category 3: Ethics & Professionalism
        [
            'category' => 'ด้านคุณธรรม จริยธรรม และจรรยาบรรณวิชาชีพ (Ethics & Responsibility)',
            'question_text' => 'ความซื่อสัตย์สุจริต การเคารพกฎระเบียบ และการรักษาความลับขององค์กร',
            'description' => 'ปฏิบัติตามกฎระเบียบ รักษาความลับข้อมูลทางธุรกิจและข้อมูลลูกค้าอย่างเคร่งครัด',
            'order_num' => 9
        ],
        [
            'category' => 'ด้านคุณธรรม จริยธรรม และจรรยาบรรณวิชาชีพ (Ethics & Responsibility)',
            'question_text' => 'ความมีวินัย ตรงต่อเวลา และความมุ่งมั่นทุ่มเทในการปฏิบัติงาน',
            'description' => 'ปฏิบัติตนตามเวลา มีความรับผิดชอบ และตั้งใจปฏิบัติงานให้สำเร็จลุล่วง',
            'order_num' => 10
        ],
        [
            'category' => 'ด้านคุณธรรม จริยธรรม และจรรยาบรรณวิชาชีพ (Ethics & Responsibility)',
            'question_text' => 'การเคารพสิทธิ ความเป็นส่วนตัว และจรรยาบรรณดิจิทัล (PDPA & Cyber Ethics)',
            'description' => 'ปฏิบัติตามมาตรฐานจริยธรรมดิจิทัล เคารพทรัพย์สินทางปัญญาและข้อมูลส่วนบุคคล',
            'order_num' => 11
        ],

        // Category 4: Adaptability & Lifelong Learning
        [
            'category' => 'ด้านความสามารถในการเรียนรู้และการปรับตัว (Adaptability & Growth)',
            'question_text' => 'ความกระตือรือร้นในการแสวงหาความรู้ใหม่และพัฒนาตนเองอย่างต่อเนื่อง',
            'description' => 'มีความใฝ่รู้ พัฒนาทักษะใหม่ๆ ให้ทันต่อการเปลี่ยนแปลงทางเทคโนโลยี',
            'order_num' => 12
        ],
        [
            'category' => 'ด้านความสามารถในการเรียนรู้และการปรับตัว (Adaptability & Growth)',
            'question_text' => 'ความสามารถในการเรียนรู้เทคโนโลยีใหม่ๆ (เช่น AI, Cloud, Tools) ได้อย่างรวดเร็ว',
            'description' => 'ปรับตัวเข้ากับเครื่องมือและกระบวนการทำงานใหม่ได้อย่างรวดเร็วและมีประสิทธิภาพ',
            'order_num' => 13
        ],
        [
            'category' => 'ด้านความสามารถในการเรียนรู้และการปรับตัว (Adaptability & Growth)',
            'question_text' => 'ความยืดหยุ่นในการทำงานและการเปิดรับข้อเสนอแนะเพื่อนำมาปรับปรุงตนเอง',
            'description' => 'พร้อมรับฟังคำแนะนำ ติชม และนำมาประยุกต์ใช้เพื่อพัฒนาการทำงานให้ดียิ่งขึ้น',
            'order_num' => 14
        ]
    ];

    $stmt = $pdo->prepare("INSERT INTO employer_survey_questions (category, question_text, description, order_num, is_active) VALUES (?, ?, ?, ?, 1)");
    foreach ($defaultQuestions as $q) {
        $stmt->execute([$q['category'], $q['question_text'], $q['description'], $q['order_num']]);
    }
}

<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
// Configuration and auto-initialization for Project Operational Reports table
require_once __DIR__ . '/database.php';

function ensureProjectReportTable($pdo) {
    static $initialized = false;
    if ($initialized) return;

    $sql = "
    CREATE TABLE IF NOT EXISTS project_operational_reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        activity_id INT NOT NULL UNIQUE,
        fiscal_year VARCHAR(10) DEFAULT '2569',
        responsible_person VARCHAR(255) NULL,
        responsible_position VARCHAR(255) NULL,
        responsible_signature VARCHAR(255) NULL,
        dean_name VARCHAR(255) DEFAULT 'ผู้ช่วยศาสตราจารย์ ดร.ภูมิพงษ์ ดวงตั้ง',
        dean_position VARCHAR(255) DEFAULT 'คณบดีคณะเทคโนโลยีดิจิทัล',
        dean_signature VARCHAR(255) NULL,
        faculty_name VARCHAR(255) DEFAULT 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
        objectives_text TEXT NULL,
        steps_text TEXT NULL,
        
        -- KPI 1: Participants (Quantity)
        kpi_target_attendees INT DEFAULT 0,
        kpi_actual_attendees INT DEFAULT 0,
        kpi_attendees_status ENUM('achieved', 'not_achieved') DEFAULT 'achieved',
        
        -- KPI 2: Mean Satisfaction Score (x̄ e.g. 3.51 vs 4.52)
        kpi_target_score DECIMAL(4,2) DEFAULT 3.51,
        kpi_actual_score DECIMAL(4,2) DEFAULT 0.00,
        kpi_score_status ENUM('achieved', 'not_achieved') DEFAULT 'achieved',

        -- KPI 3: Satisfaction Percentage (% e.g. 80% vs 90.4%)
        kpi_target_satisfaction DECIMAL(5,2) DEFAULT 80.00,
        kpi_actual_satisfaction DECIMAL(5,2) DEFAULT 0.00,
        kpi_satisfaction_status ENUM('achieved', 'not_achieved') DEFAULT 'achieved',
        
        -- Budget
        budget_allocated DECIMAL(12,2) DEFAULT 0.00,
        budget_spent DECIMAL(12,2) DEFAULT 0.00,
        
        -- Outputs & Impacts
        output_target TEXT NULL,
        output_actual TEXT NULL,
        impact_target TEXT NULL,
        impact_actual TEXT NULL,
        
        -- Problems & Suggestions
        problems TEXT NULL,
        suggestions TEXT NULL,
        
        -- Report photos (JSON)
        report_images TEXT NULL,
        
        -- Approved Project Document (PDF path)
        project_document_pdf VARCHAR(255) NULL,

        -- Approved Project Document Images (JSON array of image paths for scanned pages)
        project_document_images TEXT NULL,
        
        -- Public Visibility
        is_public TINYINT(1) DEFAULT 0,
        
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX (activity_id),
        INDEX (fiscal_year)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    
    try {
        $pdo->exec($sql);
        
        // Add new columns if missing
        $cols = $pdo->query("SHOW COLUMNS FROM project_operational_reports")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('responsible_signature', $cols)) {
            $pdo->exec("ALTER TABLE project_operational_reports ADD COLUMN responsible_signature VARCHAR(255) NULL AFTER responsible_position");
        }
        if (!in_array('dean_signature', $cols)) {
            $pdo->exec("ALTER TABLE project_operational_reports ADD COLUMN dean_signature VARCHAR(255) NULL AFTER dean_position");
        }
        if (!in_array('kpi_target_score', $cols)) {
            $pdo->exec("ALTER TABLE project_operational_reports ADD COLUMN kpi_target_score DECIMAL(4,2) DEFAULT 3.51 AFTER kpi_attendees_status");
            $pdo->exec("ALTER TABLE project_operational_reports ADD COLUMN kpi_actual_score DECIMAL(4,2) DEFAULT 0.00 AFTER kpi_target_score");
            $pdo->exec("ALTER TABLE project_operational_reports ADD COLUMN kpi_score_status ENUM('achieved', 'not_achieved') DEFAULT 'achieved' AFTER kpi_actual_score");
        }
        if (!in_array('project_document_pdf', $cols)) {
            $pdo->exec("ALTER TABLE project_operational_reports ADD COLUMN project_document_pdf VARCHAR(255) NULL AFTER report_images");
        }
        if (!in_array('project_document_images', $cols)) {
            $pdo->exec("ALTER TABLE project_operational_reports ADD COLUMN project_document_images TEXT NULL AFTER project_document_pdf");
        }
        if (!in_array('is_public', $cols)) {
            $pdo->exec("ALTER TABLE project_operational_reports ADD COLUMN is_public TINYINT(1) DEFAULT 0 AFTER project_document_images");
        }

        $initialized = true;
    } catch (PDOException $e) {
        error_log("Project Report table init error: " . $e->getMessage());
    }
}

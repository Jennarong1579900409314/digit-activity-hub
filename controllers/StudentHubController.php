<?php
require_once 'config/security.php';
require_once 'config/app.php';
require_once 'models/Student.php';

class StudentHubController {
    private $studentModel;

    // Dependency Injection: รับ $pdo เข้ามา
    public function __construct($pdo) {
        $this->studentModel = new Student($pdo);
    }

    // Method หลักสำหรับการแสดงผล
    public function index() {
        $student_id = $_GET['student_id'] ?? '';
        $student = null;
        $error = '';

        if ($student_id) {
            // เรียกใช้ Model แทนการเขียนคิวรี่ตรงๆ
            $student = $this->studentModel->findByStudentId($student_id);
            if (!$student) {
                $error = 'ไม่พบข้อมูลนักศึกษาในระบบ';
            }
        }

        $isHubOwnerOrAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true)
            || ($student && trim((string)($_SESSION['student_id'] ?? $_SESSION['portfolio_student_id'] ?? '')) === (string)($student['student_id'] ?? ''));

        // ส่งข้อมูลไปที่ View
        $this->renderView('views/student_hub.php', [
            'student_id' => $student_id,
            'student' => $student,
            'isHubOwnerOrAdmin' => $isHubOwnerOrAdmin,
            'error' => $error
        ]);
    }

    // Helper method สำหรับแยก View และส่งผ่านตัวแปรอย่างปลอดภัย
    private function renderView($viewPath, $data = []) {
        extract($data);
        require_once $viewPath;
    }
}

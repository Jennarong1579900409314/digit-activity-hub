<?php
// models/Student.php
class Student {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function findByStudentId($student_id) {
        $stmt = $this->pdo->prepare("SELECT student_id, first_name, last_name, profile_image FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
        $stmt->execute([$student_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

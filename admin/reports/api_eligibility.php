<?php
require_once __DIR__ . '/../../config/security.php';
require_once '../../config/database.php';
require_once '../../includes/activity_summary_helpers.php';
require_once '../../includes/student_profile_helpers.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(["success" => false, "message" => "Unauthorized"]);
    exit;
}

try {
    // Fetch all students
    $stmt = $pdo->prepare("SELECT student_id, first_name, last_name, major, program_type, cid, allow_other_as_elective FROM students WHERE is_deleted = 0");
    $stmt->execute();
    $students = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch all checkins with activity data
    $stmtCheckins = $pdo->prepare("
        SELECT 
            c.student_id as c_student_id,
            c.student_cid as c_student_cid,
            a.id as activity_id, 
            a.title as title 
        FROM checkins c 
        JOIN activities a ON c.activity_id = a.id 
        WHERE a.is_deleted = 0
    ");
    $stmtCheckins->execute();
    $allCheckins = $stmtCheckins->fetchAll(PDO::FETCH_ASSOC);

    // Group checkins by student_id and cid for fast lookup
    $checkinsByStudentId = [];
    $checkinsByCid = [];
    foreach ($allCheckins as $chk) {
        $sid = trim((string)$chk['c_student_id']);
        $cid = trim((string)$chk['c_student_cid']);
        
        $act = ['activity_id' => $chk['activity_id'], 'title' => $chk['title']];
        
        if (!empty($sid)) {
            $checkinsByStudentId[$sid][] = $act;
        }
        if (!empty($cid)) {
            $checkinsByCid[$cid][] = $act;
        }
    }

    $report_data = [];

    foreach ($students as $student) {
        $sid = trim((string)$student['student_id']);
        $cid = trim((string)$student['cid']);
        
        // Collect all activities for this student
        $student_activities = [];
        if (!empty($sid) && isset($checkinsByStudentId[$sid])) {
            $student_activities = array_merge($student_activities, $checkinsByStudentId[$sid]);
        }
        if (!empty($cid) && isset($checkinsByCid[$cid])) {
            $student_activities = array_merge($student_activities, $checkinsByCid[$cid]);
        }
        if (function_exists('decrypt_cid') && !empty($cid)) {
            $decrypted_cid = decrypt_cid($cid);
            if (!empty($decrypted_cid) && isset($checkinsByCid[$decrypted_cid])) {
                $student_activities = array_merge($student_activities, $checkinsByCid[$decrypted_cid]);
            }
        }
        
        // Remove duplicate checkins for same activity
        $unique_acts = [];
        $seen = [];
        foreach ($student_activities as $act) {
            if (!in_array($act['activity_id'], $seen)) {
                $seen[] = $act['activity_id'];
                $unique_acts[] = $act;
            }
        }

        // All students are processed, even if they have 0 activities

        // Analyze criteria using the existing helper function
        $analysis = analyze_student_activities($unique_acts, $sid, $student['program_type'], (bool)($student['allow_other_as_elective'] ?? 0));
        $analysis['allow_other_as_elective'] = (bool)($student['allow_other_as_elective'] ?? 0);

        $report_data[] = [
            'student_id' => $sid,
            'full_name' => trim($student['first_name'] . ' ' . $student['last_name']),
            'major' => normalize_student_major($student['major'] ?? ''),
            'year_level' => $analysis['year_level'] === 'transfer' ? 'เทียบโอน' : ($analysis['year_level'] >= 4 ? 'ปี 4 ขึ้นไป' : 'ปี ' . $analysis['year_level']),
            'program_type' => $student['program_type'],
            'mandatory_completed' => $analysis['mandatory_completed'],
            'mandatory_required' => $analysis['mandatory_required'],
            'elective_completed' => $analysis['elective_completed'],
            'elective_required' => $analysis['elective_required'],
            'substituted_mandatory' => $analysis['substituted_mandatory'],
            'total_mandatory_equivalent' => $analysis['total_mandatory_equivalent'],
            'is_passed' => $analysis['is_passed'],
            'total_activities' => count($unique_acts),
            'activities' => $analysis['categorized_activities']
        ];
    }

    echo json_encode(["success" => true, "data" => $report_data]);

} catch (Throwable $e) {
    error_log("Eligibility Report Error: " . $e->getMessage()); echo json_encode(["success" => false, "message" => $e->getMessage()]); exit;
    echo json_encode(["success" => false, "message" => "An error occurred while generating the report."]);
}

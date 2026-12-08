<?php
// Extracted Functions
if (!function_exists('getThaiDateFull')) {
function getThaiDateFull($date_str) {
    if (!$date_str) return '-';
    $timestamp = strtotime($date_str);
    if (!$timestamp) return $date_str;
    $thai_months = [
        1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 
        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
    ];
    $d = date('j', $timestamp);
    $m = $thai_months[(int)date('n', $timestamp)];
    $y = date('Y', $timestamp) + 543;
    return "$d $m $y";
}
}

class PortfolioController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $pdo = $this->pdo;

        require_once __DIR__ . '/../config/security.php';
        require_once __DIR__ . '/../includes/maintenance_check.php';
        if (!isset($_SESSION['portfolio_student_id'])) {
            header('Location: portfolio_login.php');
            exit;
        }

        require_once __DIR__ . '/../includes/activity_points.php';
        require_once __DIR__ . '/../includes/password_policy.php';
        require_once __DIR__ . '/../includes/student_profile_helpers.php';
        require_once __DIR__ . '/../includes/activity_summary_helpers.php';



$student_id = $_SESSION['portfolio_student_id'];

// Logout before opening any database connection.
if (isset($_GET['logout'])) {
    clear_student_sessions();
    header('Location: ./');
    exit;
}

// Handle Profile Update (Forced)
if (isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    header('Content-Type: application/json');
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        echo json_encode(['success' => false, 'message' => 'CSRF Token validation failed. Request blocked.']);
        exit;
    }

    require_once 'config/database.php';
    
    $update_program_type = trim($_POST['program_type'] ?? '');
    $update_faculty = normalize_student_major(trim($_POST['faculty'] ?? ''));
    
    if (empty($update_program_type) || empty($update_faculty)) {
        echo json_encode(['success' => false, 'message' => 'กรุณากรอกข้อมูลให้ครบถ้วน']);
        exit;
    }
    
    $upd = $pdo->prepare("UPDATE students SET program_type = ?, major = ? WHERE student_id = ?");
    $upd->execute([$update_program_type, $update_faculty, $student_id]);
    
    echo json_encode(['success' => true, 'message' => 'อัปเดตข้อมูลสำเร็จ']);
    exit;
}

// Handle Password Change
if (isset($_POST['action']) && $_POST['action'] === 'change_password') {
    header('Content-Type: application/json');
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        echo json_encode(['success' => false, 'message' => 'CSRF Token validation failed. Request blocked.']);
        exit;
    }

    require_once 'config/database.php';

    $old_pass = $_POST['old_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    
    $stmt = $pdo->prepare("SELECT password FROM students WHERE student_id = ?");
    $stmt->execute([$student_id]);
    $curr = $stmt->fetchColumn();
    
    if (empty($curr)) {
        if ($old_pass !== $student_id) {
            echo json_encode(['success' => false, 'message' => 'รหัสผ่านเดิมไม่ถูกต้อง']);
            exit;
        }
    } else {
        if (!password_verify($old_pass, $curr)) {
            echo json_encode(['success' => false, 'message' => 'รหัสผ่านเดิมไม่ถูกต้อง']);
            exit;
        }
    }
    
    $passwordError = validate_strong_password($new_pass);

    if ($passwordError === 'min_length') {
        echo json_encode(['success' => false, 'message' => 'รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร']);
        exit;
    }
    
    if ($passwordError === 'letter_case') {
        echo json_encode(['success' => false, 'message' => 'รหัสผ่านใหม่ต้องประกอบด้วยตัวพิมพ์ใหญ่และตัวพิมพ์เล็กภาษาอังกฤษอย่างน้อย 1 ตัวอักษร']);
        exit;
    }
    
    $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
    
    $update_email = $_POST['email'] ?? null;
    $update_program_type = $_POST['program_type'] ?? null;
    $update_faculty = isset($_POST['faculty']) ? normalize_student_major(trim($_POST['faculty'])) : null;
    
    $update_fields = ["password = ?"];
    $update_params = [$hashed];
    
    if (!empty($update_email)) {
        if (!filter_var($update_email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'รูปแบบอีเมลไม่ถูกต้อง']);
            exit;
        }
        $update_fields[] = "email = ?";
        $update_params[] = $update_email;
    }
    if (!empty($update_program_type)) {
        $update_fields[] = "program_type = ?";
        $update_params[] = $update_program_type;
    }
    if (!empty($update_faculty)) {
        $update_fields[] = "major = ?";
        $update_params[] = $update_faculty;
    }
    
    $update_params[] = $student_id;
    $set_clause = implode(", ", $update_fields);
    
    $upd = $pdo->prepare("UPDATE students SET {$set_clause} WHERE student_id = ?");
    $upd->execute($update_params);
    
    echo json_encode(['success' => true, 'message' => 'เปลี่ยนรหัสผ่านและอัปเดตข้อมูลสำเร็จ']);
    exit;
}

require_once 'config/database.php';



// Get student info from students table if exists, otherwise fallback to checkins
$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);
$checkin_student = null;

$needs_profile_update = false;
if ($student) {
    $student['major'] = normalize_student_major($student['major'] ?? '');
    if (in_array(trim($student['program_type'] ?? ''), ['ภาคเทียบโอน', 'เทียบโอน'], true)) {
        $student['program_type'] = 'ภาคเทียบโอน 4 ปี';
    }
    if (empty($student['program_type']) || !in_array($student['program_type'], ['ภาคปกติ', 'ภาคเทียบโอน 4 ปี']) || empty($student['major'])) {
        $needs_profile_update = true;
    }
}

if (!$student) {
    $stmt = $pdo->prepare("SELECT student_name, student_major, program_type FROM checkins WHERE student_id = ? AND student_name != '' LIMIT 1");
    $stmt->execute([$student_id]);
    $checkin_student = $stmt->fetch(PDO::FETCH_ASSOC);
}

$default_student_name = 'นักศึกษาไม่ทราบชื่อ';
$default_student_major = 'ไม่ระบุสาขา';

$studentProfile = portfolio_resolve_student_profile(
    $student,
    $checkin_student,
    $default_student_name,
    $default_student_major
);
$student_name = $studentProfile['name'];
$student_major = $studentProfile['major'];
$student_avatar_index = $studentProfile['avatar_index'];

// Get completed activities for this student
$stmt = $pdo->prepare("
    SELECT a.*, c.checkin_time, 
           CASE WHEN e.id IS NOT NULL THEN 'completed' ELSE 'pending' END as eval_status
    FROM checkins c 
    JOIN activities a ON c.activity_id = a.id 
    LEFT JOIN evaluations e ON c.activity_id = e.activity_id AND c.student_id = e.student_id
    WHERE c.student_id = ?
      AND a.is_deleted = 0
    ORDER BY a.id DESC
");
$stmt->execute([$student_id]);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

$activityHistory = portfolio_prepare_activity_history($activities);
$completed_activities = $activityHistory['activities'];
$total_points = $activityHistory['total_points'];

$program_type = $student['program_type'] ?? $checkin_student['program_type'] ?? '';
$activity_summary = analyze_student_activities($completed_activities, $student_id, $program_type);

$man_acts = [];
$ele_acts = [];
$other_acts = [];
$reqs = $activity_summary['reqs'];

// Get requested activities by this student
$stmt = $pdo->prepare("SELECT * FROM activities WHERE requested_by = ? AND is_deleted = 0 ORDER BY id DESC");
$stmt->execute([$student_id]);
$my_requested_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

$seen_acts = [];
foreach ($completed_activities as $act) {
    $act_id = $act['activity_id'] ?? $act['id'] ?? 0;
    if (in_array($act_id, $seen_acts)) continue;
    $seen_acts[] = $act_id;

    $act_title = $act['title'] ?? $act['name'] ?? '';
    if (is_activity_match($act_title, $reqs['mandatory_list'])) {
        $man_acts[] = $act;
    } elseif (is_activity_match($act_title, $reqs['elective_list'])) {
        $ele_acts[] = $act;
    } else {
        $other_acts[] = $act;
    }
}

usort($man_acts, function($a, $b) use ($reqs) {
    $title_a = $a['title'] ?? $a['name'] ?? '';
    $title_b = $b['title'] ?? $b['name'] ?? '';
    $idx_a = 999; $idx_b = 999;
    foreach ($reqs['mandatory_list'] as $i => $kw) { if (is_activity_match($title_a, [$kw])) { $idx_a = $i; break; } }
    foreach ($reqs['mandatory_list'] as $i => $kw) { if (is_activity_match($title_b, [$kw])) { $idx_b = $i; break; } }
    if ($idx_a === $idx_b) return ($b['id'] ?? 0) <=> ($a['id'] ?? 0);
    return $idx_a <=> $idx_b;
});

usort($ele_acts, function($a, $b) use ($reqs) {
    $title_a = $a['title'] ?? $a['name'] ?? '';
    $title_b = $b['title'] ?? $b['name'] ?? '';
    $idx_a = 999; $idx_b = 999;
    foreach ($reqs['elective_list'] as $i => $kw) { if (is_activity_match($title_a, [$kw])) { $idx_a = $i; break; } }
    foreach ($reqs['elective_list'] as $i => $kw) { if (is_activity_match($title_b, [$kw])) { $idx_b = $i; break; } }
    if ($idx_a === $idx_b) return ($b['id'] ?? 0) <=> ($a['id'] ?? 0);
    return $idx_a <=> $idx_b;
});

usort($other_acts, function($a, $b) {
    return ($b['id'] ?? 0) <=> ($a['id'] ?? 0);
});


// Calculate level or rank based on points
$rankInfo = portfolio_resolve_rank($total_points);
$rank = $rankInfo['label'];
$rank_color = $rankInfo['color'];

require_once dirname(__DIR__) . '/includes/transcript_history_helper.php';
$transcript_recent_history = transcript_history_get_student_recent($pdo, (string)$student_id, 3);

require_once 'views/portfolio.php';

    }
}

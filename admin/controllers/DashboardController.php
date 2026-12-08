<?php
// Core logic for dashboard
require_once __DIR__ . '/../../config/security.php';
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(403);
    exit('Access denied');
}

// shirt_orders table is ensured once via config/ensure_schema.php
require_once dirname(__DIR__, 2) . '/includes/student_profile_helpers.php';

// Release session lock so other pages can load simultaneously
session_write_close();

// Fetch Global Settings
$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
$res = $stmt->fetchColumn();
$globalSettings = $res ? json_decode($res, true) : [];
$isShirtShopOpen = isset($globalSettings['isShirtShopOpen']) ? filter_var($globalSettings['isShirtShopOpen'], FILTER_VALIDATE_BOOLEAN) : false;

// Real data for System Overview (cached 60s for snappy dashboard TTFB)
$total_registered = get_cached_data('dashboard_total_registered', 60, function() use ($pdo) {
    try {
        return (int)$pdo->query("SELECT COUNT(*) FROM students WHERE is_deleted = 0")->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
});

$system_visits = 0;
try {
    $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'system_visits'");
    $res = $stmt->fetchColumn();
    $system_visits = $res ? (int)$res : 0;
} catch (Exception $e) {}

// Fetch Real Data for Activities
$total_activities = get_cached_data('dashboard_total_act', 60, function() use ($pdo) {
    return (int)$pdo->query("SELECT COUNT(*) FROM activities WHERE is_deleted = 0")->fetchColumn();
});
$total_checkins = get_cached_data('dashboard_total_checkins', 60, function() use ($pdo) {
    return (int)$pdo->query("SELECT COUNT(*) FROM checkins")->fetchColumn();
});
$participation_rate = $total_registered > 0 ? round(($total_checkins / $total_registered) * 100) : 0;

$total_shirt_orders = get_cached_data('dashboard_total_shirt_orders', 60, function() use ($pdo) {
    try {
        return (int)$pdo->query("SELECT COUNT(*) FROM shirt_orders WHERE status != 'cancelled'")->fetchColumn();
    } catch (Exception $e) {
        return 0;
    }
});

  $current_year = (int)date('Y') + 543;
  $current_month = (int)date('n');
  $academic_year = $current_month < 6 ? $current_year - 1 : $current_year;
  $academic_prefix = (int)substr((string)$academic_year, -2);
  $y1 = $academic_prefix;
  $y2 = $academic_prefix - 1;
  $y3 = $academic_prefix - 2;
  $y4_or_more = $academic_prefix - 3;

  $activities_asc = get_cached_data('dashboard_activities_asc_detailed', 60, function() use ($pdo, $y1, $y2, $y3, $y4_or_more) {
      $stmt_act = $pdo->query("
          SELECT a.*, 
                 COUNT(c.id) as checkin_count,
                 SUM(CASE WHEN s.first_name LIKE 'นาย%' OR s.first_name LIKE 'นาย %' THEN 1 ELSE 0 END) as male_count,
                 SUM(CASE WHEN s.first_name LIKE 'นางสาว%' OR s.first_name LIKE 'นางสาว %' OR s.first_name LIKE 'นาง%' OR s.first_name LIKE 'นาง %' THEN 1 ELSE 0 END) as female_count,
                 SUM(CASE WHEN SUBSTRING(s.student_id, 1, 2) = '$y1' THEN 1 ELSE 0 END) as year1_count,
                 SUM(CASE WHEN SUBSTRING(s.student_id, 1, 2) = '$y2' THEN 1 ELSE 0 END) as year2_count,
                 SUM(CASE WHEN SUBSTRING(s.student_id, 1, 2) = '$y3' THEN 1 ELSE 0 END) as year3_count,
                 SUM(CASE WHEN SUBSTRING(s.student_id, 1, 2) <= '$y4_or_more' AND s.student_id != '' THEN 1 ELSE 0 END) as year4_count
          FROM activities a 
          LEFT JOIN checkins c ON a.id = c.activity_id 
          LEFT JOIN students s ON c.student_id = s.student_id
          WHERE a.is_deleted = 0
          GROUP BY a.id 
          ORDER BY a.date ASC
      ");
      return $stmt_act->fetchAll(PDO::FETCH_ASSOC);
  });

// For the normal list (Descending)
$activities = array_reverse($activities_asc);

// 1. Prepare data for Trend Chart (Line)
$trend_labels = [];
$trend_data = [];
foreach ($activities_asc as $act) {
    // Only show the day/month for compactness
    $date_formatted = date('d/m', strtotime($act['date']));
    $trend_labels[] = $date_formatted;
    $trend_data[] = (int)$act['checkin_count'];
}

// 2. Prepare data for Top 5 Activities (Bar)
$activities_sorted_by_count = $activities_asc;
usort($activities_sorted_by_count, function($a, $b) {
    return $b['checkin_count'] <=> $a['checkin_count'];
});
$top_activities = array_slice($activities_sorted_by_count, 0, 5);
$top_act_labels = [];
$top_act_data = [];
foreach ($top_activities as $act) {
    // Truncate long names
    $short_name = mb_strlen($act['title'], 'UTF-8') > 25 ? mb_substr($act['title'], 0, 25, 'UTF-8') . '...' : $act['title'];
    $top_act_labels[] = $short_name;
    $top_act_data[] = (int)$act['checkin_count'];
}

// 3. Prepare data for Major Distribution (Doughnut) — cached 60s
$majors = get_cached_data('dashboard_major_counts', 60, function() use ($pdo) {
    $stmt_major = $pdo->query("
        SELECT major, COUNT(*) as count 
        FROM students 
        WHERE is_deleted = 0
        GROUP BY major 
        ORDER BY count DESC
    ");
    return $stmt_major->fetchAll(PDO::FETCH_ASSOC);
});
$major_grouped = [];
foreach ($majors as $m) {
    $raw_name = trim((string)($m['major'] ?? ''));
    $canon = ($raw_name !== '' && $raw_name !== 'ไม่ระบุ') ? normalize_student_major($raw_name) : 'ไม่ระบุ';
    if (!isset($major_grouped[$canon])) {
        $major_grouped[$canon] = 0;
    }
    $major_grouped[$canon] += (int)$m['count'];
}
arsort($major_grouped);

$major_labels = [];
$major_data = [];
foreach ($major_grouped as $major_name => $count) {
    // Clean up "สาขาวิชา" for brevity on chart
    $display_name = $major_name;
    $display_name = str_replace('วิศวกรรมคอมพิวเตอร์', 'วิศวกรรมคอมฯ', $display_name);
    $display_name = str_replace('วิทยาการคอมพิวเตอร์', 'วิทยาการคอมฯ', $display_name);
    $display_name = str_replace('เทคโนโลยีสารสนเทศ', 'ไอที', $display_name);
    
    $major_labels[] = $display_name;
    $major_data[] = $count;
}

// 4. Prepare data for Top 5 Evaluated Activities — cached 60s
$top_evaluations = get_cached_data('dashboard_top_evaluations', 60, function() use ($pdo) {
    $stmt_eval = $pdo->query("
        SELECT 
            a.title,
            AVG(ea.score) as avg_score,
            COUNT(DISTINCT e.id) as eval_count
        FROM evaluations e
        JOIN evaluation_answers ea ON e.id = ea.evaluation_id
        JOIN activities a ON e.activity_id = a.id
        WHERE a.is_deleted = 0
        GROUP BY e.activity_id, a.title
        ORDER BY avg_score DESC, eval_count DESC
        LIMIT 5
    ");
    return $stmt_eval->fetchAll(PDO::FETCH_ASSOC) ?: [];
});

$top_eval_labels = [];
$top_eval_data = [];
foreach ($top_evaluations as $eval) {
    $short_name = mb_strlen($eval['title'], 'UTF-8') > 25 ? mb_substr($eval['title'], 0, 25, 'UTF-8') . '...' : $eval['title'];
    $top_eval_labels[] = $short_name;
    $top_eval_data[] = round((float)$eval['avg_score'], 2);
}

// 5. Prepare data for Calendar
$calendar_events = [];
foreach ($activities_asc as $act) {
    $date_parts = explode(' ถึง ', $act['date']);
    
    // Parse start date properly for FullCalendar (Requires YYYY-MM-DD)
    $start_raw = trim($date_parts[0]);
    $start_time = strtotime(str_replace('/', '-', $start_raw));
    $start = $start_time ? date('Y-m-d', $start_time) : $start_raw;
    
    // FullCalendar end date is exclusive, so add 1 day if end date exists
    $end = null;
    if (isset($date_parts[1])) {
        $end_time = strtotime(str_replace('/', '-', trim($date_parts[1])));
        if ($end_time) {
            $end = date('Y-m-d', strtotime('+1 day', $end_time));
        }
    }
    
    $calendar_events[] = [
        'id' => $act['id'],
        'title' => $act['title'],
        'start' => $start,
        'end' => $end,
        'url' => 'activity/view.php?id=' . $act['id'],
        'backgroundColor' => ($act['status'] == 'open') ? '#f97316' : '#64748b', // Orange for open, Slate for closed
        'borderColor' => 'transparent',
        'textColor' => '#ffffff'
    ];
}
$calendar_events_json = json_encode($calendar_events);

// The variables above are now available to the caller
?>

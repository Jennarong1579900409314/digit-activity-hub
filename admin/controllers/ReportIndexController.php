<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';
require_once '../../config/project_report_db.php';
ensureProjectReportTable($pdo);

// Get the academic year for filtering if needed
$year = $_GET['year'] ?? '';

// Get all unique fiscal years for the dropdown
$stmtYears = $pdo->query("SELECT DISTINCT fiscal_year FROM project_operational_reports WHERE fiscal_year IS NOT NULL AND fiscal_year != '' ORDER BY fiscal_year DESC");
$db_years = $stmtYears ? $stmtYears->fetchAll(PDO::FETCH_COLUMN) : [];

// Add static years so dropdown is never empty even if DB has no data
$current_thai_year = date('Y') + 543;
$static_years = [$current_thai_year + 1, $current_thai_year, $current_thai_year - 1, $current_thai_year - 2];
$fiscal_years = array_unique(array_merge($db_years, $static_years));
rsort($fiscal_years);


// Fetch activities and their report status
$query = "
    SELECT 
        a.id, 
        a.title, 
        a.date, 
        a.location, 
        r.id as report_id,
        r.fiscal_year,
        r.budget_allocated,
        r.budget_spent,
        r.kpi_actual_attendees,
        r.is_public,
        (SELECT COUNT(*) FROM checkins c WHERE c.activity_id = a.id) as checkin_count
    FROM activities a
    LEFT JOIN project_operational_reports r ON a.id = r.activity_id
    WHERE a.is_deleted = 0
    " . ($year ? " AND (r.fiscal_year = :year OR (r.fiscal_year IS NULL AND '2569' = :year)) " : "") . "
    ORDER BY a.date DESC
";
$stmt = $pdo->prepare($query);
if ($year) {
    $stmt->execute(['year' => $year]);
} else {
    $stmt->execute();
}
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate Statistics
$total_projects = count($activities);
$completed_reports = 0;
$total_allocated = 0;
$total_spent = 0;
$total_attendees = 0;

foreach ($activities as $p) {
    if (!empty($p['report_id'])) {
        $completed_reports++;
        $total_allocated += (float)($p['budget_allocated'] ?? 0);
        $total_spent += (float)($p['budget_spent'] ?? 0);
        $actualAttendees = $p['kpi_actual_attendees'] > 0 ? $p['kpi_actual_attendees'] : $p['checkin_count'];
        $total_attendees += $actualAttendees;
    }
}

require_once '../views/reports_index.php';
?>

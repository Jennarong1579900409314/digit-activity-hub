<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';

// Fetch all activities (excluding deleted or history ones)
$stmt = $pdo->query("
    SELECT a.id, a.title, a.date, a.location, COALESCE(ec.eval_count, 0) as eval_count 
    FROM activities a
    LEFT JOIN (
        SELECT activity_id, COUNT(DISTINCT id) as eval_count
        FROM evaluations
        GROUP BY activity_id
    ) ec ON a.id = ec.activity_id
    WHERE a.is_deleted = 0
    ORDER BY a.id DESC
");
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);


require_once '../views/evaluations_index.php';
?>

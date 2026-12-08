<?php
require_once __DIR__ . '/../../config/security.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';

$activity_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$activity_title = 'ไม่พบข้อมูลกิจกรรม';
$activity_date_loc = '';

if ($activity_id > 0) {
    $stmt = $pdo->prepare("SELECT title, date, location FROM activities WHERE id = ?");
    $stmt->execute([$activity_id]);
    $act = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($act) {
        $activity_title = $act['title'];
        $activity_date_loc = "วันที่: " . ($act['date'] ?: '-') . " | สถานที่จัด: " . ($act['location'] ?: '-');
    }
}

require_once '../views/activity_view.php';
?>

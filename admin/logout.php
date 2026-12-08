<?php
require_once __DIR__ . '/../config/security.php';
if (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    try {
        require_once __DIR__ . '/../config/database.php';
        require_once __DIR__ . '/../includes/admin_usage_log.php';
        record_admin_usage($pdo, [
            'event_type' => 'logout',
            'module' => 'ออกจากระบบ',
            'action_label' => 'ออกจากระบบผู้ดูแล',
            'method' => 'GET',
            'request_path' => '/admin/logout.php',
            'force' => true,
        ]);
    } catch (\Throwable $e) {}
}
session_destroy();
header("Location: ../");
exit;
?>

<?php
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';
require_once 'includes/maintenance_check.php';
require_once 'controllers/StudentHubController.php';
$controller = new StudentHubController($pdo);
$controller->index();
?>

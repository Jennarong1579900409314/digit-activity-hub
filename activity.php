<?php
require_once 'config/database.php';
require_once 'controllers/ActivityPageController.php';
$controller = new ActivityPageController($pdo);
$controller->index();
?>

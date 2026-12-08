<?php
require_once 'config/database.php';
require_once 'controllers/ShirtOrderController.php';
$controller = new ShirtOrderController($pdo);
$controller->index();
?>

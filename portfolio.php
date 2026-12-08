<?php
require_once 'config/database.php';
require_once 'controllers/PortfolioController.php';
$controller = new PortfolioController($pdo);
$controller->index();
?>

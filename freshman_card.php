<?php
require_once 'config/database.php';
require_once 'controllers/CardController.php';
$controller = new CardController($pdo);
$controller->index();
?>

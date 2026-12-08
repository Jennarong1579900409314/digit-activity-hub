<?php
require_once __DIR__ . '/../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

require_once '../config/database.php';
require_once '../config/cache.php';

// Load controller logic (provides variables for the view)
require_once 'controllers/DashboardController.php';

// Render view
require_once 'views/dashboard.php';

<?php
// Extracted Functions


class ActivityPageController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $pdo = $this->pdo;
        
if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../config/security.php';
}
require_once 'config/database.php';
require_once 'includes/maintenance_check.php';
include 'includes/header.php';
include 'includes/navbar.php';
require_once 'views/activity.php';

    }
}

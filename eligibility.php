<?php
require_once 'config/app.php';
require_once 'config/database.php';
require_once 'config/security.php';
require_once 'includes/maintenance_check.php';
require_once 'includes/activity_summary_helpers.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }

$isHome = false;
$isAct = false;
$isPort = false;
$isWalkinPage = false;
$isNews = false;
$isCriteria = true;

// Check if news module has articles (matches navbar.php schema)
$hasNews = false;
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM news");
    if ($stmt->fetchColumn() > 0) $hasNews = true;
} catch (Exception $e) {}

include 'views/eligibility.php';

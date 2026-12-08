<?php
require_once __DIR__ . '/../../config/security.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

$perms = $_SESSION['admin_permissions'] ?? [];
$isSuper = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') || (isset($_SESSION['admin_username']) && $_SESSION['admin_username'] === 'D.crru');
if (!$isSuper && !empty($perms) && !in_array('all', $perms) && !in_array('eligibility', $perms)) {
    header("Location: ../dashboard.php");
    exit;
}

require_once '../views/reports_eligibility.php';
?>

<?php
require_once __DIR__ . '/../../config/security.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

// Permission check
$perms = $_SESSION['admin_permissions'] ?? [];
$isSuperAdmin = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') || (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === 'D.crru');
$hasJobAccess = $isSuperAdmin || empty($perms) || in_array('all', $perms) || in_array('jobs', $perms) || in_array('alumni', $perms) || in_array('news', $perms) || in_array('students', $perms);

if (!$hasJobAccess) {
    $_SESSION['flash_error'] = "คุณไม่มีสิทธิ์เข้าถึงส่วนงานจัดการประกาศรับสมัครงาน";
    header("Location: ../dashboard.php");
    exit;
}

$pageTitle = "จัดการประกาศรับสมัครงาน & ฝึกงาน (Career & Internship Hub)";
require_once __DIR__ . '/../views/jobs_index.php';

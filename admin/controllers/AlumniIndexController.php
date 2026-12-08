<?php
require_once __DIR__ . '/../../config/security.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

// Permission check
$perms = $_SESSION['admin_permissions'] ?? [];
$isSuperAdmin = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') || (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === 'D.crru');
$hasAlumniAccess = $isSuperAdmin || empty($perms) || in_array('all', $perms) || in_array('students', $perms) || in_array('alumni', $perms);

if (!$hasAlumniAccess) {
    $_SESSION['flash_error'] = "คุณไม่มีสิทธิ์เข้าถึงส่วนงานจัดการทำเนียบศิษย์เก่า";
    header("Location: ../dashboard.php");
    exit;
}

$pageTitle = "จัดการทำเนียบศิษย์เก่า (DIGIT Alumni Management)";
require_once __DIR__ . '/../views/alumni_index.php';

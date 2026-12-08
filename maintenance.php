<?php
require_once 'config/app.php';
require_once 'config/database.php';

// If maintenance mode is turned off, redirect to index
$stmt_maint = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
$res_maint = $stmt_maint->fetchColumn();
if ($res_maint) {
    $maintSettings = json_decode($res_maint, true);
    $isMaintenance = isset($maintSettings['isMaintenanceMode']) ? filter_var($maintSettings['isMaintenanceMode'], FILTER_VALIDATE_BOOLEAN) : false;
    
    if (!$isMaintenance) {
        header("Location: " . app_url(''));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ปิดปรับปรุงระบบชั่วคราว | DIGIT.CRRU</title>
    <link rel="stylesheet" href="assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #fafafa; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 lg:p-8 antialiased selection:bg-orange-200 selection:text-orange-900 relative overflow-hidden">

    <!-- Decorative subtle background blobs (light orange/red) -->
    <div class="absolute top-0 right-0 w-[600px] h-[600px] bg-orange-100/50 rounded-full blur-[100px] -translate-y-1/2 translate-x-1/3 z-0 pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-[500px] h-[500px] bg-red-50/50 rounded-full blur-[100px] translate-y-1/3 -translate-x-1/4 z-0 pointer-events-none"></div>

    <div class="w-full max-w-[550px] bg-white rounded-[2.5rem] shadow-[0_20px_60px_-15px_rgba(0,0,0,0.05)] border border-slate-100 relative z-10 overflow-hidden text-center p-8 sm:p-12 pb-10">
        
        <!-- Top Gradient Bar -->
        <div class="absolute top-0 left-0 right-0 h-2 bg-gradient-to-r from-orange-400 to-red-500"></div>

        <div class="w-24 h-24 bg-red-50 text-red-500 rounded-[1.75rem] flex items-center justify-center mx-auto mb-8 shadow-sm border border-red-100 animate-pulse">
            <i class="ph-fill ph-warning-octagon text-5xl"></i>
        </div>

        <h1 class="text-3xl sm:text-4xl font-black text-slate-800 tracking-tight mb-4">ปิดปรับปรุงระบบชั่วคราว</h1>
        
        <p class="text-slate-500 text-base sm:text-lg mb-8 leading-relaxed">
            ขออภัยในความไม่สะดวก ขณะนี้ระบบกำลังอยู่ระหว่างการปิดปรับปรุงและอัปเดตข้อมูล เพื่อเพิ่มประสิทธิภาพในการใช้งาน <br>
            <span class="font-bold text-orange-600">กรุณากลับมาใช้งานใหม่อีกครั้งในภายหลัง</span>
        </p>
        
        <div class="bg-orange-50 border border-orange-100 p-4 rounded-2xl inline-block mb-10 shadow-inner">
            <p class="text-sm font-bold text-orange-600 flex items-center gap-2">
                <i class="ph-bold ph-gear animate-spin text-lg"></i> ระบบจะกลับมาใช้งานได้เร็วๆ นี้
            </p>
        </div>

        <div class="border-t border-slate-100 pt-8 mt-2 text-sm font-medium text-slate-400 flex flex-col items-center justify-center">
            <p>DIGIT.CRRU - ระบบจัดการกิจกรรมนักศึกษา</p>
            <a href="<?= app_url('admin/login.php') ?>" class="mt-4 text-[12px] font-bold text-slate-300 hover:text-slate-500 transition-colors inline-flex items-center gap-1">
                <i class="ph-fill ph-lock-key"></i> สำหรับผู้ดูแลระบบ
            </a>
        </div>
    </div>
</body>
</html>













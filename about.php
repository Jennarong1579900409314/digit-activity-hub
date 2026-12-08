<?php
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';
require_once 'includes/maintenance_check.php';
include 'includes/header.php';
?>
<?php include 'includes/navbar.php'; ?>

<div class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-12 pb-32 md:pb-12">
    <!-- Hero Section -->
    <div class="text-center mb-16 fade-in">
        <div class="inline-flex items-center justify-center p-3 bg-blue-600/10 rounded-2xl mb-6">
            <i class="ph-fill ph-student text-5xl text-blue-600 dark:text-blue-400"></i>
        </div>
        <h1 class="text-4xl md:text-5xl font-black text-slate-800 dark:text-white mb-6 tracking-tight">เกี่ยวกับพวกเรา <br/><span class="text-transparent bg-clip-text bg-gradient-to-r from-blue-600 to-emerald-500">DIGIT.CRRU</span></h1>
        <p class="text-lg text-slate-500 dark:text-slate-400 max-w-2xl mx-auto font-medium">ศูนย์กลางข้อมูลและกิจกรรม สำหรับนักศึกษาสาขาเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</p>
    </div>

    <!-- Features Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
        <a href="<?= app_url('') ?>" class="glass bg-white dark:bg-slate-900 p-8 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-lg hover:-translate-y-1 transition-all duration-300 block">
            <div class="w-14 h-14 bg-orange-100 dark:bg-orange-950/60 text-orange-600 dark:text-orange-400 rounded-2xl flex items-center justify-center mb-6">
                <i class="ph-fill ph-calendar-check text-3xl"></i>
            </div>
            <h3 class="text-xl font-bold text-slate-800 dark:text-white mb-3">จัดการกิจกรรม</h3>
            <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-4">ระบบที่ช่วยให้นักศึกษาสามารถติดตามและลงทะเบียนเข้าร่วมกิจกรรมต่างๆ ของคณะได้อย่างง่ายดาย</p>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 dark:text-indigo-400">ดูรายการกิจกรรม <i class="ph-bold ph-arrow-right"></i></span>
        </a>
        <a href="<?= app_url('shirt_order.php') ?>" class="glass bg-white dark:bg-slate-900 p-8 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-lg hover:-translate-y-1 transition-all duration-300 block">
            <div class="w-14 h-14 bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 rounded-2xl flex items-center justify-center mb-6">
                <i class="ph-fill ph-t-shirt text-3xl"></i>
            </div>
            <h3 class="text-xl font-bold text-slate-800 dark:text-white mb-3">ระบบสั่งจองเสื้อคณะ</h3>
            <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-4">ติดตามสถานะการสั่งซื้อและชำระเงินค่าเสื้อสาขา/คณะ แบบเรียลไทม์ พร้อมการแจ้งเตือน</p>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-600 dark:text-emerald-400">ไปหน้าระบบจองเสื้อ <i class="ph-bold ph-arrow-right"></i></span>
        </a>
        <a href="<?= app_url('eligibility.php') ?>" class="glass bg-white dark:bg-slate-900 p-8 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-lg hover:-translate-y-1 transition-all duration-300 block">
            <div class="w-14 h-14 bg-purple-100 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 rounded-2xl flex items-center justify-center mb-6">
                <i class="ph-fill ph-certificate text-3xl"></i>
            </div>
            <h3 class="text-xl font-bold text-slate-800 dark:text-white mb-3">ตรวจสอบสิทธิ์กิจกรรม</h3>
            <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-4">เช็กประวัติการเข้าร่วมกิจกรรม และจำนวนชั่วโมง/เกณฑ์กิจกรรมก่อนออกฝึกงานได้ด้วยตนเองตลอดเวลา</p>
            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 dark:text-indigo-400">ตรวจสอบสิทธิ์ของฉัน <i class="ph-bold ph-arrow-right"></i></span>
        </a>
    </div>

    <div class="flex flex-wrap items-center justify-center gap-3">
        <a href="<?= app_url('') ?>" class="lp-btn-secondary px-5 py-2.5 rounded-xl text-sm inline-flex items-center gap-2">
            <i class="ph-bold ph-house"></i>
            <span>กลับหน้าหลัก</span>
        </a>
        <a href="<?= app_url('manual.php') ?>" class="lp-btn-secondary px-5 py-2.5 rounded-xl text-sm inline-flex items-center gap-2">
            <i class="ph-bold ph-book-bookmark"></i>
            <span>คู่มือการใช้งาน</span>
        </a>
        <a href="<?= app_url('contact.php') ?>" class="lp-btn-primary px-5 py-2.5 rounded-xl text-sm inline-flex items-center gap-2">
            <i class="ph-bold ph-chat-circle-dots"></i>
            <span>ติดต่อสอบถาม</span>
        </a>
    </div>

</div>

<?php include 'includes/footer.php'; ?>

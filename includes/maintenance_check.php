<?php
// Check maintenance mode
try {
    if (isset($pdo)) {
        $stmt_maint = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
        $settingsRow = $stmt_maint->fetchColumn();
        if ($settingsRow) {
            $settings = json_decode($settingsRow, true);
            if (isset($settings['isMaintenanceMode']) && $settings['isMaintenanceMode'] === true) {
                // Allow if admin is logged in
                if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
                    $endTime = $settings['maintenanceEndTime'] ?? '';
                    $countdownHTML = "";
                    $countdownScript = "";
                    if (!empty($endTime)) {
                        $countdownHTML = "<div class='mt-10 bg-slate-950/80 p-8 rounded-[2rem] border border-red-900/30 shadow-2xl relative overflow-hidden'>
                            <div class='absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-red-600 via-orange-500 to-red-600'></div>
                            <p class='text-slate-300 text-lg mb-6 font-bold flex items-center justify-center gap-2'>
                                <span class='w-2 h-2 rounded-full bg-red-500 animate-pulse'></span>
                                นับถอยหลังเปิดระบบ
                                <span class='w-2 h-2 rounded-full bg-red-500 animate-pulse'></span>
                            </p>
                            <div class='flex justify-center gap-3 sm:gap-6 text-white font-black' id='countdown-timer'>
                                <div class='flex flex-col items-center bg-slate-900 p-4 w-20 sm:w-24 rounded-2xl border border-slate-800 shadow-inner'>
                                    <span class='text-4xl sm:text-5xl text-red-500 mb-1' id='cd-days'>00</span>
                                    <span class='text-sm text-slate-500 font-medium'>วัน</span>
                                </div>
                                <div class='text-3xl sm:text-4xl text-slate-700 self-center -mt-6'>:</div>
                                <div class='flex flex-col items-center bg-slate-900 p-4 w-20 sm:w-24 rounded-2xl border border-slate-800 shadow-inner'>
                                    <span class='text-4xl sm:text-5xl text-red-500 mb-1' id='cd-hours'>00</span>
                                    <span class='text-sm text-slate-500 font-medium'>ชม.</span>
                                </div>
                                <div class='text-3xl sm:text-4xl text-slate-700 self-center -mt-6'>:</div>
                                <div class='flex flex-col items-center bg-slate-900 p-4 w-20 sm:w-24 rounded-2xl border border-slate-800 shadow-inner'>
                                    <span class='text-4xl sm:text-5xl text-red-500 mb-1' id='cd-mins'>00</span>
                                    <span class='text-sm text-slate-500 font-medium'>นาที</span>
                                </div>
                                <div class='text-3xl sm:text-4xl text-slate-700 self-center -mt-6 hidden sm:block'>:</div>
                                <div class='flex flex-col items-center bg-slate-900 p-4 w-20 sm:w-24 rounded-2xl border border-slate-800 shadow-inner hidden sm:flex'>
                                    <span class='text-4xl sm:text-5xl text-red-500 mb-1' id='cd-secs'>00</span>
                                    <span class='text-sm text-slate-500 font-medium'>วิ.</span>
                                </div>
                            </div>
                        </div>";
                        $countdownScript = "<script>
                            const targetDate = new Date('$endTime').getTime();
                            const timer = setInterval(() => {
                                const now = new Date().getTime();
                                const distance = targetDate - now;
                                if (distance < 0) {
                                    clearInterval(timer);
                                    document.getElementById('countdown-timer').innerHTML = '<span class=\"text-2xl font-bold text-green-500 py-6\">ระบบเปิดให้ใช้งานแล้ว! <br><a href=\"./\" class=\"inline-block mt-4 text-lg text-white bg-green-600 hover:bg-green-700 px-6 py-2 rounded-full\">คลิกเพื่อเข้าสู่ระบบ</a></span>';
                                    return;
                                }
                                const days = Math.floor(distance / (1000 * 60 * 60 * 24));
                                const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                                const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                                const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                                document.getElementById('cd-days').innerText = days.toString().padStart(2, '0');
                                document.getElementById('cd-hours').innerText = hours.toString().padStart(2, '0');
                                document.getElementById('cd-mins').innerText = minutes.toString().padStart(2, '0');
                                if (document.getElementById('cd-secs')) document.getElementById('cd-secs').innerText = seconds.toString().padStart(2, '0');
                            }, 1000);
                        </script>";
                    }
                    
                    // Show maintenance page
                    echo "<!DOCTYPE html>
<html lang='th'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>ปิดปรับปรุงระบบ | DIGIT.CRRU</title>
    <link rel='stylesheet' href='assets/css/style.css'>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Prompt', sans-serif; }
    </style>
</head>
<body class='bg-slate-950 h-screen flex flex-col items-center justify-center relative overflow-hidden py-10'>
    <div class='absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[800px] h-[800px] bg-red-600/10 rounded-full blur-[120px]'></div>
    <div class='text-center p-6 sm:p-10 bg-slate-900/80 backdrop-blur-2xl border border-slate-800 rounded-[3rem] w-full max-w-2xl mx-4 relative z-10 shadow-2xl'>
        <div class='text-7xl mb-6 animate-bounce'>🚧</div>
        <h1 class='text-3xl md:text-5xl font-black text-white mb-6'>ปิดปรับปรุงระบบชั่วคราว</h1>
        <p class='text-slate-400 text-lg md:text-xl font-medium px-4'>ขออภัยในความไม่สะดวก ระบบกำลังอยู่ระหว่างการอัปเดต<br class='hidden md:block'>เพื่อประสบการณ์การใช้งานที่ดียิ่งขึ้นครับ</p>
        $countdownHTML
    </div>
    $countdownScript
</body>
</html>";
                    exit;
                }
            }
        }
    }
} catch (Exception $e) {}
?>

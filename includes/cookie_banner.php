<!-- Linear Pro Floating Cookie Banner (Light & Dark Mode, Clear of Mobile Bottom Nav) -->
<div id="cookie-banner" style="width: calc(100vw - 5.5rem); max-width: 24rem;" class="fixed bottom-20 md:bottom-6 left-4 md:left-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-3.5 sm:p-5 rounded-2xl shadow-2xl z-[120] transform translate-y-[160%] transition-transform duration-500">
    <div class="flex flex-col gap-3">
        <!-- Header -->
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <div class="flex items-center justify-center w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 shrink-0">
                    <i class="ph-bold ph-cookie text-lg"></i>
                </div>
                <h3 class="font-bold text-slate-800 dark:text-white text-sm sm:text-base">คุกกี้และนโยบาย</h3>
            </div>
            <button type="button" id="close-cookies" aria-label="ปิดแถบคุกกี้" class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>
        
        <!-- Content -->
        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
            เว็บไซต์นี้ใช้คุกกี้เพื่อมอบประสบการณ์ที่ดีที่สุดและจดจำการตั้งค่าของคุณ กดยอมรับเพื่อใช้งานต่อได้อย่างราบรื่น
        </p>
        
        <!-- Actions -->
        <div class="flex items-center gap-2.5">
            <button type="button" id="accept-cookies" class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs sm:text-sm py-2.5 rounded-xl transition-colors shadow-sm cursor-pointer">
                ยอมรับทั้งหมด
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const cookieBanner = document.getElementById('cookie-banner');
    const acceptBtn = document.getElementById('accept-cookies');
    const closeBtn = document.getElementById('close-cookies');
    
    // ตรวจสอบว่าเคยให้ความยินยอมไปแล้วหรือยัง
    if (!localStorage.getItem('cookie_consent_accepted')) {
        setTimeout(() => {
            cookieBanner.classList.remove('translate-y-[160%]');
            cookieBanner.classList.add('translate-y-0');
        }, 600);
    }
    
    function hideBanner() {
        cookieBanner.classList.remove('translate-y-0');
        cookieBanner.classList.add('translate-y-[160%]');
        window.dispatchEvent(new CustomEvent('digit:cookie-banner-closed'));
    }

    acceptBtn.addEventListener('click', function() {
        localStorage.setItem('cookie_consent_accepted', 'true');
        hideBanner();
    });

    closeBtn.addEventListener('click', function() {
        sessionStorage.setItem('cookie_banner_dismissed', 'true');
        hideBanner();
    });
});
</script>

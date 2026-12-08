<!-- System Feedback Widget -->
<div id="feedback-widget-container" class="fixed bottom-[100px] md:bottom-6 right-4 md:right-6 z-30 flex flex-col items-end pointer-events-none">
    
    <!-- Floating Button -->
    <button id="feedback-toggle-btn" aria-label="ประเมินระบบ" class="pointer-events-auto lp-btn-primary w-12 h-12 rounded-full shadow-lg flex items-center justify-center transition-transform hover:scale-105 active:scale-95 group cursor-pointer">
        <i class="ph-fill ph-star text-xl group-hover:hidden"></i>
        <i class="ph-bold ph-chat-text text-xl hidden group-hover:block"></i>
    </button>

    <!-- Feedback Card (Hidden by default) -->
    <div id="feedback-card" class="pointer-events-auto lp-surface absolute bottom-16 right-0 mb-4 w-[320px] rounded-2xl shadow-2xl opacity-0 translate-y-4 invisible transition-all duration-300 origin-bottom-right overflow-hidden">
        <div class="p-4 border-b border-slate-200 dark:border-slate-800 flex justify-between items-center bg-slate-50 dark:bg-slate-900">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg lp-badge-indigo flex items-center justify-center">
                    <i class="ph-fill ph-star"></i>
                </div>
                <h3 class="font-bold lp-text-title text-sm">ประเมินความพึงพอใจระบบ</h3>
            </div>
            <button id="feedback-close-btn" class="lp-btn-secondary rounded-lg w-8 h-8 flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x"></i>
            </button>
        </div>
        
        <div class="p-5">
            <p class="text-sm lp-text-muted mb-4 text-center">คุณพึงพอใจกับการใช้งานระบบมากน้อยเพียงใด?</p>
            
            <!-- Star Rating -->
            <div class="flex justify-center gap-2 mb-4" id="feedback-stars">
                <?php for($i=1; $i<=5; $i++): ?>
                <button type="button" data-rating="<?= $i ?>" class="star-btn text-slate-300 dark:text-slate-600 hover:text-indigo-500 hover:scale-110 transition-all text-3xl cursor-pointer">
                    <i class="ph-fill ph-star"></i>
                </button>
                <?php endfor; ?>
            </div>
            <p id="rating-text" class="text-center text-xs text-indigo-600 dark:text-indigo-400 font-bold mb-4 h-4"></p>

            <div class="mb-4">
                <textarea id="feedback-comment" rows="3" placeholder="ข้อเสนอแนะเพิ่มเติม (ถ้ามี)..." class="lp-input w-full rounded-xl px-3 py-2 text-sm transition-colors resize-none"></textarea>
            </div>
            
            <button id="submit-feedback-btn" disabled class="lp-btn-primary w-full disabled:bg-slate-300 dark:disabled:bg-slate-700 disabled:border-slate-300 dark:disabled:border-slate-700 disabled:cursor-not-allowed py-2.5 rounded-xl transition-colors flex items-center justify-center gap-2 cursor-pointer">
                <span>ส่งผลประเมิน</span>
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toggleBtn = document.getElementById('feedback-toggle-btn');
    const closeBtn = document.getElementById('feedback-close-btn');
    const card = document.getElementById('feedback-card');
    const stars = document.querySelectorAll('.star-btn');
    const ratingText = document.getElementById('rating-text');
    const submitBtn = document.getElementById('submit-feedback-btn');
    const commentInput = document.getElementById('feedback-comment');
    
    let currentRating = 0;
    const ratingLabels = ['', 'ควรปรับปรุงอย่างยิ่ง', 'พอใช้', 'ปานกลาง', 'ดี', 'ดีมาก'];

    function toggleCard() {
        const isHidden = card.classList.contains('invisible');
        if (isHidden) {
            card.classList.remove('invisible', 'opacity-0', 'translate-y-4');
            card.classList.add('opacity-100', 'translate-y-0', 'scale-100');
            toggleBtn.classList.add('scale-0');
        } else {
            card.classList.add('invisible', 'opacity-0', 'translate-y-4');
            card.classList.remove('opacity-100', 'translate-y-0', 'scale-100');
            toggleBtn.classList.remove('scale-0');
            setTimeout(() => {
                if(submitBtn.classList.contains('bg-green-500')) return;
                currentRating = 0;
                updateStars(0);
                commentInput.value = '';
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span>ส่งผลประเมิน</span>';
            }, 300);
        }
    }

    toggleBtn.addEventListener('click', toggleCard);
    closeBtn.addEventListener('click', toggleCard);

    function updateStars(rating) {
        stars.forEach(star => {
            const starValue = parseInt(star.dataset.rating);
            if (starValue <= rating) {
                star.classList.remove('text-slate-300', 'dark:text-slate-600');
                star.classList.add('text-indigo-500');
            } else {
                star.classList.add('text-slate-300', 'dark:text-slate-600');
                star.classList.remove('text-indigo-500');
            }
        });
        ratingText.innerText = rating > 0 ? ratingLabels[rating] : '';
    }

    stars.forEach(star => {
        star.addEventListener('mouseover', function() {
            updateStars(parseInt(this.dataset.rating));
        });
        
        star.addEventListener('mouseout', function() {
            updateStars(currentRating);
        });
        
        star.addEventListener('click', function() {
            currentRating = parseInt(this.dataset.rating);
            updateStars(currentRating);
            submitBtn.disabled = false;
        });
    });

    submitBtn.addEventListener('click', async function() {
        if (currentRating === 0) return;
        
        const originalText = this.innerHTML;
        this.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i>';
        this.disabled = true;

        try {
            const response = await fetch('api/save_feedback.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    rating: currentRating,
                    comment: commentInput.value
                })
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.innerHTML = '<i class="ph-bold ph-check"></i> ขอบคุณครับ!';
                this.classList.remove('lp-btn-primary');
                this.classList.add('bg-emerald-600', 'hover:bg-emerald-700');
                
                setTimeout(() => {
                    toggleCard();
                    localStorage.setItem('digit_system_feedback_timestamp', Date.now().toString()); localStorage.removeItem('digit_system_feedback_submitted');
                    setTimeout(() => { document.getElementById('feedback-widget-container').style.display = 'none'; }, 300);
                }, 1500);
            } else {
                alert('เกิดข้อผิดพลาด: ' + result.message);
                this.innerHTML = originalText;
                this.disabled = false;
            }
        } catch (e) {
            alert('เกิดข้อผิดพลาดในการส่งข้อมูล');
            this.innerHTML = originalText;
            this.disabled = false;
        }
    });

    
    let lastTime = localStorage.getItem('digit_system_feedback_timestamp');
    let legacy = localStorage.getItem('digit_system_feedback_submitted');
    
    // Migrate legacy 'true' to current timestamp to give them 3 months of peace
    if (legacy === 'true') {
        lastTime = Date.now().toString();
        localStorage.setItem('digit_system_feedback_timestamp', lastTime);
        localStorage.removeItem('digit_system_feedback_submitted');
    }

    if (lastTime) {
        const threeMonthsMs = 90 * 24 * 60 * 60 * 1000; // 90 days
        if (Date.now() - parseInt(lastTime) < threeMonthsMs) {
            document.getElementById('feedback-widget-container').style.display = 'none';
        }
    }

});
</script>

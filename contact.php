<?php
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';
require_once 'includes/maintenance_check.php';
include 'includes/header.php';
?>
<?php include 'includes/navbar.php'; ?>

<!-- Main Container -->
<div class="flex-1 w-full max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-32 lg:pb-12 lg:pt-12 fade-in relative z-10">

    <div class="text-center mb-10">
        <div
            class="w-20 h-20 bg-blue-600/10 text-blue-600 dark:text-blue-400 rounded-2xl flex items-center justify-center mx-auto mb-5 rotate-3 shadow-sm">
            <i class="ph-fill ph-chat-circle-dots text-5xl"></i>
        </div>
        <h1 class="text-3xl md:text-4xl font-light text-slate-800 dark:text-white mb-2">ติดต่อสอบถาม</h1>
        <p class="text-slate-500 dark:text-slate-400 font-light">มีปัญหาการใช้งาน ติดต่อเราได้เลยครับ</p>
    </div>

    <div class="glass bg-white/80 dark:bg-slate-900 p-6 md:p-10 rounded-2xl border border-slate-200/80 dark:border-slate-800 shadow-xl relative overflow-hidden">
        <!-- Decoration -->
        <div
            class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 bg-blue-400 rounded-full mix-blend-multiply filter blur-3xl opacity-10 pointer-events-none">
        </div>

        <form id="contactForm" onsubmit="submitContact(event)" class="space-y-6 relative z-10">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="contact_student_id" class="block text-sm font-light text-slate-700 dark:text-slate-200 mb-2">รหัสนักศึกษา (ถ้ามี)</label>
                    <div class="relative">
                        <i
                            class="ph-fill ph-identification-card absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xl"></i>
                        <input type="text" id="contact_student_id" placeholder="เช่น 6612345678"
                            class="w-full pl-12 pr-4 py-3.5 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all outline-none font-light text-slate-800 dark:text-slate-100">
                    </div>
                </div>

                <div>
                    <label for="contact_topic" class="block text-sm font-light text-slate-700 dark:text-slate-200 mb-2">หัวข้อเรื่อง</label>
                    <div class="relative">
                        <i class="ph-fill ph-list absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-xl"></i>
                        <select id="contact_topic" required
                            class="w-full pl-12 pr-4 py-3.5 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all outline-none font-light text-slate-800 dark:text-slate-100 appearance-none">
                            <option value="">-- เลือกหัวข้อปัญหา --</option>
                            <option value="ปัญหาการเช็กชื่อ">ปัญหาการเช็กชื่อกิจกรรม</option>
                            <option value="ปัญหาการสั่งซื้อเสื้อ">ปัญหาการสั่งจองเสื้อ</option>
                            <option value="ติดต่อสโมสรนักศึกษา">ติดต่อสโมสรนักศึกษา</option>
                            <option value="ข้อเสนอแนะ">ข้อเสนอแนะ/แจ้งปัญหาการใช้งานเว็บไซต์</option>
                            <option value="อื่นๆ ">อื่นๆ </option>
                        </select>
                    </div>
                </div>
            </div>

            <div>
                <label for="contact_message" class="block text-sm font-light text-slate-700 dark:text-slate-200 mb-2">รายละเอียดข้อความ</label>
                <textarea id="contact_message" required rows="5"
                    placeholder="อธิบายปัญหาที่คุณพบ หรือข้อความที่ต้องการติดต่อ..."
                    class="w-full p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all outline-none font-light text-slate-800 dark:text-slate-100 resize-none"></textarea>
            </div>

            <button type="submit" id="btn-submit-contact"
                class="group relative w-full py-4 mt-2 bg-[#0F172A] text-white font-light rounded-2xl shadow-[0_4px_12px_-3px_rgba(15,23,42,0.3)] hover:shadow-[0_6px_16px_-4px_rgba(15,23,42,0.4)] hover:-translate-y-1 transition-all duration-300 flex justify-center items-center gap-2 overflow-hidden cursor-pointer">
                <i
                    class="ph-bold ph-paper-plane-right text-xl group-hover:text-orange-400 group-hover:translate-x-1 group-hover:-translate-y-1 transition-all duration-300"></i>
                <span>ส่งข้อความ</span>
                <div
                    class="absolute inset-0 bg-white/10 translate-y-full group-hover:translate-y-0 transition-transform duration-300 pointer-events-none">
                </div>
            </button>
        </form>

        <!-- Success Message (Hidden by default) -->
        <div id="contactSuccess" class="hidden text-center py-8">
            <div
                class="w-24 h-24 bg-emerald-100 text-emerald-500 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="ph-fill ph-check-circle text-5xl"></i>
            </div>
            <h2 class="text-2xl font-light text-slate-800 dark:text-white mb-2">ส่งข้อความสำเร็จ</h2>
            <p class="text-slate-500 dark:text-slate-400 font-light mb-6">ทางเราได้รับข้อความของคุณเรียบร้อยแล้ว แอดมินจะดำเนินการตรวจสอบและติดต่อกลับโดยเร็วที่สุด</p>
            <button type="button" onclick="resetContactForm()"
                class="group relative px-8 py-3 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-blue-500 hover:bg-blue-50 dark:hover:bg-slate-700 text-blue-600 dark:text-blue-400 font-light rounded-2xl transition-all shadow-sm flex justify-center items-center gap-2 mx-auto mt-6 cursor-pointer">
                <i
                    class="ph-bold ph-arrow-counter-clockwise text-lg group-hover:-rotate-90 transition-transform duration-500"></i>
                ส่งข้อความใหม่
            </button>
        </div>
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
        <a href="<?= app_url('') ?>" class="lp-btn-secondary px-4 py-2 rounded-xl text-xs sm:text-sm inline-flex items-center gap-1.5">
            <i class="ph-bold ph-house"></i>
            <span>กลับหน้าหลัก</span>
        </a>
        <a href="<?= app_url('manual.php') ?>" class="lp-btn-secondary px-4 py-2 rounded-xl text-xs sm:text-sm inline-flex items-center gap-1.5">
            <i class="ph-bold ph-book-bookmark"></i>
            <span>คู่มือใช้งาน</span>
        </a>
    </div>

</div>

<!-- Toast Notification -->
<div id="toast"
    class="fixed top-24 right-6 transform translate-x-full opacity-0 transition-all duration-300 bg-red-500 text-white px-6 py-3 rounded-2xl shadow-xl flex items-center gap-3 z-50">
    <i class="ph-bold ph-warning-circle text-xl"></i>
    <span class="font-light text-sm" id="toast_msg">Error</span>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.checkStudentSession && window.checkStudentSession()) {
            document.getElementById('contact_student_id').value = window.currentStudent.id;
        }
    });

    async function submitContact(e) {
        e.preventDefault();
        const btn = document.getElementById('btn-submit-contact');
        const originalText = btn.innerHTML;

        const student_id = document.getElementById('contact_student_id').value;
        const topic = document.getElementById('contact_topic').value;
        const message = document.getElementById('contact_message').value;

        if (!topic || !message) {
            Swal.fire({
                icon: 'warning',
                title: 'ข้อมูลไม่ครบถ้วน',
                text: 'กรุณากรอกหัวข้อและรายละเอียดข้อความให้ครบถ้วน',
                confirmButtonText: 'ตกลง',
                confirmButtonColor: '#3b82f6'
            });
            return;
        }

        btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin text-lg"></i> กำลังส่ง...';
        btn.disabled = true;

        try {
            const res = await window.apiCall('submitContact', {
                student_id: student_id,
                topic: topic,
                message: message
            });

            if (res.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'ส่งข้อความสำเร็จ!',
                    html: '<p style="font-size:15px;">แอดมินได้รับข้อความของคุณเรียบร้อยแล้ว<br>และจะรีบดำเนินการตรวจสอบโดยเร็วที่สุดครับ</p>',
                    confirmButtonText: 'ตกลง',
                    confirmButtonColor: '#3b82f6'
                }).then(() => {
                    document.getElementById('contactForm').classList.add('hidden');
                    document.getElementById('contactSuccess').classList.remove('hidden');
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: res.message || 'ไม่สามารถส่งข้อความได้ กรุณาลองใหม่อีกครั้ง',
                    confirmButtonText: 'ตกลง',
                    confirmButtonColor: '#ef4444'
                });
            }
        } catch (error) {
            Swal.fire({
                icon: 'error',
                title: 'การเชื่อมต่อขัดข้อง',
                text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง',
                confirmButtonText: 'ตกลง',
                confirmButtonColor: '#ef4444'
            });
        }

        btn.innerHTML = originalText;
        btn.disabled = false;
    }

    function resetContactForm() {
        document.getElementById('contactForm').reset();
        if (window.checkStudentSession && window.checkStudentSession()) {
            document.getElementById('contact_student_id').value = window.currentStudent.id;
        }
        document.getElementById('contactSuccess').classList.add('hidden');
        document.getElementById('contactForm').classList.remove('hidden');
    }
</script>

<?php include 'includes/footer.php'; ?>

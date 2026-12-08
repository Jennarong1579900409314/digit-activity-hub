<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';

$activity_id = $_GET['id'] ?? null;
if (!$activity_id) {
    header("Location: ./");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM activities WHERE id = ?");
$stmt->execute([$activity_id]);
$activity = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$activity) {
    header("Location: ./");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าใบประกาศนียบัตร | Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">
    <?php include '../../includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden relative">
        <header class="md:hidden bg-slate-900 text-white p-4 flex justify-between items-center">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-800 text-slate-200 rounded-xl hover:bg-slate-700 transition-colors mr-3">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <h1 class="text-xl font-light">DIGIT</h1>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-4 md:p-8 pb-32 w-full max-w-5xl mx-auto">
            <div class="mb-8 flex items-center justify-between">
                <div>
                    <h2 class="text-2xl md:text-3xl font-light text-slate-800">ตั้งค่าใบประกาศนียบัตร</h2>
                    <p class="text-slate-500 mt-1">กิจกรรม: <?= htmlspecialchars($activity['title'] ?? '') ?></p>
                </div>
                <a href="./" class="px-4 py-2 bg-white border border-slate-200 text-slate-600 rounded-xl hover:bg-slate-50 font-light transition-colors flex items-center gap-2">
                    <i class="ph-bold ph-arrow-left"></i> กลับ
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                <div class="lg:col-span-12">
                    <form onsubmit="saveCertSettings(event)" class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 md:p-8">
                        <input type="hidden" id="activity_id" value="<?= htmlspecialchars($activity_id) ?>">
                        
                        <!-- Images -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 p-6 bg-slate-50 rounded-2xl border border-slate-100">
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">ภาพพื้นหลังใบประกาศ (Template)</label>
                                <div class="relative flex items-center justify-center w-full h-40 md:h-48 border-2 border-slate-300 border-dashed rounded-xl hover:bg-slate-100 transition-colors cursor-pointer overflow-hidden group" onclick="document.getElementById('cert_template').click()">
                                    <input type="file" id="cert_template" accept="image/*" class="hidden" onchange="previewImage(this, 'templatePreview')">
                                    <div id="templateIcon" class="flex flex-col items-center <?= !empty($activity['cert_template']) ? 'hidden' : '' ?>">
                                        <i class="ph-bold ph-image text-3xl text-slate-400 mb-2 group-hover:text-slate-600"></i>
                                        <span class="text-sm text-slate-500 group-hover:text-slate-700">คลิกเพื่ออัปโหลดรูปภาพ</span>
                                    </div>
                                    <img id="templatePreview" src="<?= !empty($activity['cert_template']) ? '../../' . htmlspecialchars($activity['cert_template']) : '' ?>" class="absolute inset-0 w-full h-full object-cover <?= empty($activity['cert_template']) ? 'hidden' : '' ?>">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">รูปลายเซ็น (พื้นหลังใส PNG)</label>
                                <div class="relative flex items-center justify-center w-full h-40 md:h-48 border-2 border-slate-300 border-dashed rounded-xl hover:bg-slate-100 transition-colors cursor-pointer overflow-hidden group" onclick="document.getElementById('cert_signature').click()">
                                    <input type="file" id="cert_signature" accept="image/*" class="hidden" onchange="previewImage(this, 'signaturePreview')">
                                    <div id="signatureIcon" class="flex flex-col items-center <?= !empty($activity['cert_signature']) ? 'hidden' : '' ?>">
                                        <i class="ph-bold ph-signature text-3xl text-slate-400 mb-2 group-hover:text-slate-600"></i>
                                        <span class="text-sm text-slate-500 group-hover:text-slate-700">คลิกเพื่ออัปโหลดลายเซ็น</span>
                                    </div>
                                    <img id="signaturePreview" src="<?= !empty($activity['cert_signature']) ? '../../' . htmlspecialchars($activity['cert_signature']) : '' ?>" class="absolute inset-0 w-full h-full object-contain p-4 <?= empty($activity['cert_signature']) ? 'hidden' : '' ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Texts -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 p-6 bg-slate-50 rounded-2xl border border-slate-100">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-light text-slate-700 mb-2">ชื่อหัวกระดาษ (Title)</label>
                                <input type="text" id="cert_title" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-slate-900 outline-none" value="<?= htmlspecialchars($activity['cert_title'] ?? 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย') ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-light text-slate-700 mb-2">ข้อความรอง (Subtitle)</label>
                                <input type="text" id="cert_subtitle" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-slate-900 outline-none" value="<?= htmlspecialchars($activity['cert_subtitle'] ?? 'ขอมอบวุฒิบัตรฉบับนี้ให้ไว้เพื่อแสดงว่า') ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-light text-slate-700 mb-2">ข้อความอธิบาย 1</label>
                                <input type="text" id="cert_desc1" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-slate-900 outline-none" value="<?= htmlspecialchars($activity['cert_desc1'] ?? 'ได้เข้าร่วมกิจกรรม') ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-light text-slate-700 mb-2">ข้อความอธิบาย 2 (ปกติคือชื่อกิจกรรม)</label>
                                <input type="text" id="cert_desc2" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-slate-900 outline-none" value="<?= htmlspecialchars($activity['cert_desc2'] ?? $activity['title']) ?>">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-light text-slate-700 mb-2">ข้อความอวยพร (ด้านล่าง)</label>
                                <input type="text" id="cert_footer" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-slate-900 outline-none" value="<?= htmlspecialchars($activity['cert_footer'] ?? 'ขอให้ประสบความสุขสวัสดิ์ ความเจริญ และรักษาคุณความดีไว้ตลอดไป') ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">ข้อความวันเดือนปี</label>
                                <input type="text" id="cert_date_text" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-slate-900 outline-none" value="<?= htmlspecialchars($activity['cert_date_text'] ?? 'ให้ไว้ ณ วันที่ ...') ?>">
                            </div>
                            <div class="hidden">
                                <textarea id="cert_text" rows="3"><?= htmlspecialchars($activity['cert_text'] ?? "ผ่านการเข้าร่วมกิจกรรม " . $activity['title']) ?></textarea>
                            </div>
                        </div>

                        <!-- Signer -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8 p-6 bg-slate-50 rounded-2xl border border-slate-100">
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">ชื่อผู้ลงนาม</label>
                                <input type="text" id="cert_signer_name" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-slate-900 outline-none" value="<?= htmlspecialchars($activity['cert_signer_name'] ?? '(ผู้ช่วยศาสตราจารย์ ดร.ภูมิพงษ์ ดวงตั้ง)') ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">ตำแหน่งผู้ลงนาม</label>
                                <input type="text" id="cert_signer_pos" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-slate-900 outline-none" value="<?= htmlspecialchars($activity['cert_signer_pos'] ?? 'คณบดีคณะเทคโนโลยีดิจิทัล') ?>">
                            </div>
                        </div>

                        <div class="flex justify-end gap-3 border-t border-slate-100 pt-6">
                            <button type="button" onclick="previewCert()" class="px-6 py-3 bg-slate-100 text-slate-700 hover:bg-slate-200 font-light rounded-xl transition-colors flex items-center gap-2">
                                <i class="ph-bold ph-eye"></i> ดูตัวอย่าง
                            </button>
                            <button type="submit" id="btn-save" class="px-8 py-3 bg-slate-900 text-white hover:bg-slate-800 font-light rounded-xl shadow-sm transition-colors flex items-center gap-2">
                                <i class="ph-bold ph-floppy-disk"></i> บันทึกการตั้งค่า
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <!-- Certificate Preview Modal -->
    <div id="previewModal" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl w-full max-w-4xl overflow-hidden shadow-2xl relative">
            <button type="button" onclick="document.getElementById('previewModal').classList.add('hidden')" class="absolute top-4 right-4 w-10 h-10 bg-slate-100 rounded-full flex items-center justify-center text-slate-600 hover:bg-slate-200 z-10 transition-colors">
                <i class="ph-bold ph-x text-xl"></i>
            </button>
            <div class="p-6 bg-slate-50 border-b border-slate-100">
                <h3 class="text-xl font-light">ตัวอย่างใบประกาศนียบัตร</h3>
            </div>
            <div class="p-8 bg-slate-100 flex justify-center">
                <div id="certLayout" class="bg-white shadow-md relative w-full aspect-[1.414/1] overflow-hidden" style="background-image: url('../../<?= $activity['cert_template'] ?? '' ?>'); background-size: cover; background-position: center; max-width: 900px;">
                    <div class="absolute inset-0 flex flex-col items-center justify-start text-center px-12 pt-[18%] pb-4">
                        <div>
                            <h1 id="preview_title" class="text-1xl md:text-3xl font-light text-[#1e3a8a] leading-tight" style="font-family: 'Prompt', sans-serif;">
                                <?= htmlspecialchars($activity['cert_title'] ?? 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย') ?>
                            </h1>
                            <p id="preview_subtitle" class="text-slate-400 mt-1 text-base md:text-lg font-light">
                                <?= htmlspecialchars($activity['cert_subtitle'] ?? 'ขอมอบวุฒิบัตรฉบับนี้ให้ไว้เพื่อแสดงว่า') ?>
                            </p>
                        </div>
                        <h2 class="text-3xl md:text-5xl font-light text-slate-900 mt-4 md:mt-6" style="font-family: 'Prompt', sans-serif;">สมมติ นามสมมติ</h2>
                        <div class="mt-1 md:mt-3 space-y-1 md:space-y-2">
                            <p id="preview_desc1" class="text-lg md:text-xl font-light text-slate-700">
                                <?= htmlspecialchars($activity['cert_desc1'] ?? 'ได้เข้าร่วมกิจกรรม') ?>
                            </p>
                            <p id="preview_desc2" class="text-lg md:text-xl text-[#d97706] font-light leading-snug px-8">
                                <?= htmlspecialchars($activity['cert_desc2'] ?? $activity['title']) ?>
                            </p>
                        </div>
                        <div class="mt-1 md:mt-3">
                            <p id="preview_footer" class="text-slate-600 text-sm md:text-base font-light leading-relaxed">
                                <?= htmlspecialchars($activity['cert_footer'] ?? 'ขอให้ประสบความสุขสวัสดิ์ ความเจริญ และรักษาคุณความดีไว้ตลอดไป') ?>
                            </p>
                            <p id="preview_date" class="text-slate-800 font-light mt-1 text-sm md:text-base">
                                <?= htmlspecialchars($activity['cert_date_text'] ?? 'ให้ไว้ ณ วันที่ ...') ?>
                            </p>
                        </div>
                        <div class="mt-2 md:mt-4 flex flex-col items-center">
                            <?php if (!empty($activity['cert_signature'])): ?>
                                <img src="../../<?= $activity['cert_signature'] ?>" class="h-12 md:h-16 object-contain mb-0 md:mb-1 relative z-10 mix-blend-multiply">
                            <?php else: ?>
                                <div class="h-12 md:h-16 mb-1"></div>
                            <?php endif; ?>
                            <p id="preview_signer_name" class="text-xs md:text-sm font-light text-slate-800">
                                <?= htmlspecialchars($activity['cert_signer_name'] ?? '(ผู้ช่วยศาสตราจารย์ ดร.ภูมิพงษ์ ดวงตั้ง)') ?>
                            </p>
                            <p id="preview_signer_pos" class="text-[10px] md:text-xs text-slate-600">
                                <?= htmlspecialchars($activity['cert_signer_pos'] ?? 'คณบดีคณะเทคโนโลยีดิจิทัล') ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function previewImage(input, imgId) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    const img = document.getElementById(imgId);
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                    const icon = document.getElementById(imgId.replace('Preview', 'Icon'));
                    if (icon) icon.classList.add('hidden');
                    if (imgId === 'templatePreview') {
                        document.getElementById('certLayout').style.backgroundImage = `url(${e.target.result})`;
                    }
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function previewCert() {
            document.getElementById('preview_title').innerText = document.getElementById('cert_title').value;
            document.getElementById('preview_subtitle').innerText = document.getElementById('cert_subtitle').value;
            document.getElementById('preview_desc1').innerText = document.getElementById('cert_desc1').value;
            document.getElementById('preview_desc2').innerText = document.getElementById('cert_desc2').value;
            document.getElementById('preview_footer').innerText = document.getElementById('cert_footer').value;
            document.getElementById('preview_date').innerText = document.getElementById('cert_date_text').value;
            document.getElementById('preview_signer_name').innerText = document.getElementById('cert_signer_name').value;
            document.getElementById('preview_signer_pos').innerText = document.getElementById('cert_signer_pos').value;
            document.getElementById('previewModal').classList.remove('hidden');
        }

        async function saveCertSettings(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-save');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="ph-bold ph-spinner-gap animate-spin"></i> กำลังบันทึก...';
            btn.disabled = true;
            try {
                const fd = new FormData();
                fd.append('action', 'save_cert_settings');
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                fd.append('activity_id', document.getElementById('activity_id').value);
                fd.append('cert_text', document.getElementById('cert_text').value);
                fd.append('cert_title', document.getElementById('cert_title').value);
                fd.append('cert_subtitle', document.getElementById('cert_subtitle').value);
                fd.append('cert_desc1', document.getElementById('cert_desc1').value);
                fd.append('cert_desc2', document.getElementById('cert_desc2').value);
                fd.append('cert_footer', document.getElementById('cert_footer').value);
                fd.append('cert_date_text', document.getElementById('cert_date_text').value);
                fd.append('cert_signer_name', document.getElementById('cert_signer_name').value);
                fd.append('cert_signer_pos', document.getElementById('cert_signer_pos').value);

                const templateFile = document.getElementById('cert_template').files[0];
                if (templateFile) fd.append('cert_template', templateFile);

                const signatureFile = document.getElementById('cert_signature').files[0];
                if (signatureFile) fd.append('cert_signature', signatureFile);

                const res = await fetch('../api/certificates.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (!data.success) throw new Error(data.message || 'เกิดข้อผิดพลาดในการบันทึก');
                
                Swal.fire({
                    icon: 'success',
                    title: 'บันทึกสำเร็จ!',
                    text: 'บันทึกใบประกาศนียบัตรเรียบร้อยแล้ว',
                    customClass: { popup: 'rounded-2xl p-6', confirmButton: 'px-6 py-3 bg-slate-900 text-white rounded-xl' }
                }).then(() => { location.reload(); });
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'ข้อผิดพลาด',
                    text: err.message,
                    customClass: { popup: 'rounded-2xl p-6' }
                });
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }
    </script>
</body>
</html>














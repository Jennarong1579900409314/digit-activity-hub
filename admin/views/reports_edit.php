<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดทำเล่มรายงาน: <?= htmlspecialchars($activity['title']) ?> | DIGIT.ADMIN</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=<?= time() ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">
    
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden relative">
        
        <!-- Mobile Header -->
        <header class="md:hidden bg-slate-900 text-white p-4 flex justify-between items-center">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-800 text-slate-200 rounded-xl hover:bg-slate-700 transition-colors mr-3">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <h1 class="text-xl font-light text-white">DIGIT.ADMIN</h1>
            </div>
            <a href="../logout.php" class="p-2 bg-red-500 text-white rounded-lg"><i class="ph-bold ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 sm:p-6 lg:p-8">
            <div class="max-w-5xl mx-auto space-y-6">
                
                <!-- Back Link & Action Bar -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <a href="./" class="inline-flex items-center text-sm font-light text-slate-500 hover:text-orange-600 transition-colors">
                        <i class="ph-bold ph-arrow-left mr-1.5"></i> กลับไปหน้ารายการรายงาน
                    </a>
                    
                    <div class="flex items-center gap-2">
                        <a href="print_report.php?id=<?= $activity_id ?>" target="_blank" rel="noopener noreferrer" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white font-light rounded-xl text-sm transition-all shadow-sm flex items-center gap-1.5">
                            <i class="ph-bold ph-printer text-orange-400"></i> พิมพ์เล่มรายงาน (PDF)
                        </a>
                        <?php
                        $cleanTitleWord = preg_replace('/[^\p{L}\p{M}\p{N}\-_]+/u', '_', $activity['title'] ?? 'โครงการ');
                        $cleanTitleWord = trim(preg_replace('/_+/', '_', $cleanTitleWord), '_');
                        $wordFilename = "รายงานผลตามแผนปฏิบัติการ_" . $cleanTitleWord . "_" . ($val_fiscal_year ?? $val_year ?? '2569') . ".doc";
                        ?>
                        <a href="export_word.php?id=<?= $activity_id ?>" download="<?= htmlspecialchars($wordFilename) ?>" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-light rounded-xl text-sm transition-all shadow-sm flex items-center gap-1.5">
                            <i class="ph-bold ph-microsoft-word-logo"></i> ส่งออก Word (.doc)
                        </a>
                    </div>
                </div>

                <!-- Alert Messages -->
                <?php if (!empty($success_msg)): ?>
                    <script>
                        Swal.fire({
                            icon: 'success',
                            title: 'สำเร็จ!',
                            text: '<?= $success_msg ?>',
                            confirmButtonColor: '#f97316'
                        });
                    
    
    </script>
                <?php endif; ?>

                <?php if (!empty($error_msg)): ?>
                    <div class="p-4 bg-red-50 border border-red-200 text-red-700 rounded-2xl text-sm font-light">
                        <?= $error_msg ?>
                    </div>
                <?php endif; ?>

                <!-- Form Card -->
                <form method="POST" enctype="multipart/form-data" class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
<input type="hidden" name="csrf_token" value="<?= function_exists('generate_csrf_token') ? htmlspecialchars(generate_csrf_token()) : '' ?>">
                    <input type="hidden" name="delete_project_doc" id="delete_project_doc" value="0">
                    <input type="hidden" name="delete_responsible_sig" id="delete_responsible_sig" value="0">
                    <input type="hidden" name="delete_dean_sig" id="delete_dean_sig" value="0">
                    
                    <!-- Form Header Banner -->
                    <div class="p-6 bg-gradient-to-r from-orange-500 to-amber-500 text-white flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-light bg-white/20 text-white uppercase tracking-wider">แบบฟอร์มรายงานผลการดำเนินโครงการ</span>
                            <h2 class="text-xl sm:text-2xl font-light text-white mt-1"><?= htmlspecialchars($activity['title']) ?></h2>
                            <p class="text-xs text-orange-100 mt-0.5">จัดเมื่อวันที่ <?= formatThaiDate($activity['date']) ?> | ผู้เช็คชื่อเข้าร่วมจริง <?= number_format($stats['total_attendees']) ?> คน | ค่าเฉลี่ยประเมิน x̄ = <?= $stats['overall_mean'] ?> (<?= $stats['overall_level'] ?>)</p>
                        </div>
                        <button type="button" onclick="autoSyncStats()" class="px-4 py-2.5 bg-white text-orange-600 hover:bg-orange-50 font-light rounded-xl text-xs shadow-md transition-all active:scale-95 flex items-center gap-1.5 shrink-0">
                            <i class="ph-bold ph-lightning text-base"></i> ดึงข้อมูลอัตโนมัติ (Auto-Sync)
                        </button>
                    </div>

                    <div class="p-6 sm:p-8 space-y-8">
                        
                        <!-- หมวดที่ 0: ข้อมูลหน้าปก & ผู้ลงนาม -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
                                <i class="ph-fill ph-identification-card text-orange-500 text-lg"></i>
                                <h3 class="font-light text-slate-800 text-base">ข้อมูลหน้าปกและผู้ลงนาม</h3>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">ปีงบประมาณ พ.ศ. <span class="text-red-500">*</span></label>
                                    <select name="fiscal_year" id="fiscal_year" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none cursor-pointer">
                                        <option value="">-- เลือกปีงบประมาณ --</option>
                                        <?php 
                                        $current_thai_year = date('Y') + 543;
                                        for($y = $current_thai_year + 2; $y >= $current_thai_year - 5; $y--): 
                                        ?>
                                            <option value="<?= $y ?>" <?= $val_year == $y ? 'selected' : '' ?>><?= $y ?></option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">ชื่อผู้รับผิดชอบโครงการ <span class="text-red-500">*</span></label>
                                    <input type="text" name="responsible_person" id="responsible_person" value="<?= htmlspecialchars($val_resp_person) ?>" placeholder="เช่น อาจารย์สมชาย ใจดี" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">ตำแหน่งผู้รับผิดชอบ</label>
                                    <input type="text" name="responsible_position" id="responsible_position" value="<?= htmlspecialchars($val_resp_pos) ?>" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">ชื่อหัวหน้าหน่วยงาน (คณบดี)</label>
                                    <input type="text" name="dean_name" id="dean_name" value="<?= htmlspecialchars($val_dean_name) ?>" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">ตำแหน่งคณบดี</label>
                                    <input type="text" name="dean_position" id="dean_position" value="<?= htmlspecialchars($val_dean_pos) ?>" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none">
                                </div>
                            </div>

                            <!-- แนบลายเซ็นผู้รับผิดชอบโครงการ และคณบดี -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                                <!-- ลายเซ็นผู้รับผิดชอบโครงการ -->
                                <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-light text-slate-700 flex items-center gap-1.5">
                                            <i class="ph-bold ph-signature text-orange-500 text-base"></i> แนบลายเซ็นผู้รับผิดชอบโครงการ
                                        </span>
                                        <?php if (!empty($val_resp_sig) && file_exists('../../' . $val_resp_sig)): ?>
                                            <span class="text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-md font-light">มีลายเซ็นแล้ว</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (!empty($val_resp_sig) && file_exists('../../' . $val_resp_sig)): ?>
                                        <div class="flex items-center justify-between p-3 bg-white rounded-xl border border-slate-200" id="respSigBox">
                                            <div class="flex items-center gap-3">
                                                <div class="w-24 h-12 bg-slate-50 border border-slate-100 rounded-lg flex items-center justify-center overflow-hidden p-1">
                                                    <img src="../../<?= htmlspecialchars($val_resp_sig) ?>" class="max-w-full max-h-full object-contain">
                                                </div>
                                                <span class="text-xs font-light text-slate-600">ลายเซ็นปัจจุบัน</span>
                                            </div>
                                            <button type="button" onclick="confirmDeleteSig('responsible')" class="px-2.5 py-1.5 bg-red-100 hover:bg-red-200 text-red-700 font-light rounded-lg text-xs transition-colors">
                                                <i class="ph-bold ph-trash"></i> ลบ
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <div class="<?= (!empty($val_resp_sig) && file_exists('../../' . $val_resp_sig)) ? 'hidden' : '' ?>" id="uploadRespSigBox">
                                        <input type="file" name="responsible_sig_file" accept="image/png,image/jpeg,image/webp" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-light file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 cursor-pointer">
                                        <span class="text-[11px] text-slate-400 block mt-1">* แนะนำไฟล์รูป PNG พื้นหลังโปร่งใส</span>
                                    </div>
                                </div>

                                <!-- ลายเซ็นคณบดี -->
                                <div class="p-4 bg-slate-50 border border-slate-200 rounded-2xl space-y-3">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-light text-slate-700 flex items-center gap-1.5">
                                            <i class="ph-bold ph-signature text-orange-500 text-base"></i> แนบลายเซ็นหัวหน้าหน่วยงาน (คณบดี)
                                        </span>
                                        <?php if (!empty($val_dean_sig) && file_exists('../../' . $val_dean_sig)): ?>
                                            <span class="text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-md font-light">มีลายเซ็นแล้ว</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if (!empty($val_dean_sig) && file_exists('../../' . $val_dean_sig)): ?>
                                        <div class="flex items-center justify-between p-3 bg-white rounded-xl border border-slate-200" id="deanSigBox">
                                            <div class="flex items-center gap-3">
                                                <div class="w-24 h-12 bg-slate-50 border border-slate-100 rounded-lg flex items-center justify-center overflow-hidden p-1">
                                                    <img src="../../<?= htmlspecialchars($val_dean_sig) ?>" class="max-w-full max-h-full object-contain">
                                                </div>
                                                <span class="text-xs font-light text-slate-600">ลายเซ็นปัจจุบัน</span>
                                            </div>
                                            <button type="button" onclick="confirmDeleteSig('dean')" class="px-2.5 py-1.5 bg-red-100 hover:bg-red-200 text-red-700 font-light rounded-lg text-xs transition-colors">
                                                <i class="ph-bold ph-trash"></i> ลบ
                                            </button>
                                        </div>
                                    <?php endif; ?>

                                    <div class="<?= (!empty($val_dean_sig) && file_exists('../../' . $val_dean_sig)) ? 'hidden' : '' ?>" id="uploadDeanSigBox">
                                        <input type="file" name="dean_sig_file" accept="image/png,image/jpeg,image/webp" class="w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-light file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 cursor-pointer">
                                        <span class="text-[11px] text-slate-400 block mt-1">* แนะนำไฟล์รูป PNG พื้นหลังโปร่งใส</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- หมวดที่ 1: สำเนาโครงการที่ได้รับการอนุมัติ (แนบไฟล์รูปภาพเอกสารโครงการ) -->
                        <div class="space-y-5 bg-gradient-to-br from-amber-50/70 via-orange-50/30 to-amber-50/70 p-6 rounded-3xl border border-amber-200/80 shadow-xs">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-amber-200/80 pb-4">
                                <div class="flex items-start sm:items-center gap-3">
                                    <div class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-orange-500 to-amber-500 text-white flex items-center justify-center shadow-sm shrink-0">
                                        <i class="ph-fill ph-file-image text-xl"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-light text-slate-800 text-base flex items-center gap-2 flex-wrap">
                                            <span>ส่วนที่ 1: สำเนาโครงการที่ได้รับการอนุมัติ (แนบรูปภาพเอกสาร)</span>
                                            <span class="text-[11px] bg-orange-100 text-orange-700 px-2.5 py-0.5 rounded-full font-light border border-orange-200">ตามระเบียบงานสารบรรณ</span>
                                        </h3>
                                        <p class="text-xs text-slate-500 mt-0.5">แนบไฟล์รูปภาพเอกสารโครงการฉบับจริง (เช่น หน้าบันทึกข้อความ, แบบเสนอโครงการ, ใบประมาณการงบประมาณที่มีลายมือชื่ออนุมัติ)</p>
                                    </div>
                                </div>

                                <button type="button" onclick="document.getElementById('proposal_images_files').click()" class="px-4 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-light rounded-xl text-xs shadow-xs transition-all active:scale-95 flex items-center gap-1.5 shrink-0 self-start sm:self-auto">
                                    <i class="ph-bold ph-plus-circle text-base"></i> เพิ่มรูปภาพหน้าเอกสาร
                                </button>
                            </div>

                            <!-- List of Existing / Uploaded Proposal Image Pages -->
                            <div id="proposalImagesContainer" class="space-y-3">
                                <?php if (!empty($val_proposal_images)): ?>
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-light text-slate-700 flex items-center gap-1.5">
                                            <i class="ph-fill ph-check-circle text-emerald-500"></i>
                                            หน้าเอกสารโครงการที่แนบไว้แล้ว (<?= count($val_proposal_images) ?> หน้า)
                                        </span>
                                        <span class="text-[11px] text-slate-400">คลิกที่รูปเพื่อดูภาพขนาดใหญ่ หรือกดลบหากต้องการเปลี่ยน</span>
                                    </div>

                                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4" id="proposalImagesGrid">
                                        <?php foreach ($val_proposal_images as $idx => $pImg): ?>
                                            <div class="proposal-card relative group bg-white border border-slate-200 rounded-2xl p-2.5 shadow-xs transition-all hover:border-orange-400 hover:shadow-md" id="proposal_card_<?= $idx ?>">
                                                <input type="hidden" name="existing_proposal_images[]" value="<?= htmlspecialchars($pImg) ?>">
                                                
                                                <div class="relative aspect-[3/4] bg-slate-100 rounded-xl overflow-hidden cursor-pointer border border-slate-100" onclick="viewFullImage('<?= htmlspecialchars($pImg) ?>', 'หน้า <?= $idx + 1 ?>')">
                                                    <img src="../../<?= htmlspecialchars($pImg) ?>" alt="เอกสารหน้า <?= $idx + 1 ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                                    <div class="absolute inset-0 bg-black/30 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-white">
                                                        <span class="px-2.5 py-1 bg-black/60 backdrop-blur-xs rounded-lg text-xs font-light flex items-center gap-1">
                                                            <i class="ph-bold ph-magnifying-glass-plus"></i> ดูภาพขยาย
                                                        </span>
                                                    </div>
                                                    
                                                    <!-- Page Badge -->
                                                    <div class="absolute top-2 left-2 px-2 py-0.5 bg-slate-900/80 backdrop-blur-xs text-white text-[11px] font-light rounded-md shadow-xs">
                                                        หน้า <?= $idx + 1 ?>
                                                    </div>
                                                </div>

                                                <div class="mt-2 flex items-center justify-between gap-1">
                                                    <span class="text-[11px] font-light text-slate-600 truncate max-w-[120px]"><?= basename($pImg) ?></span>
                                                    <button type="button" onclick="removeExistingProposalImage(<?= $idx ?>)" class="p-1.5 text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg text-xs font-light transition-colors" title="ลบหน้านี้">
                                                        <i class="ph-bold ph-trash text-sm"></i>
                                                    </button>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Upload Box for Proposal Images -->
                            <div>
                                <label id="proposalDropArea" class="relative flex flex-col items-center justify-center p-6 border-2 border-dashed border-amber-300 hover:border-orange-500 rounded-2xl bg-white hover:bg-amber-50/40 transition-all cursor-pointer group shadow-2xs">
                                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-amber-100 to-orange-100 group-hover:from-orange-100 group-hover:to-amber-200 text-orange-600 flex items-center justify-center mb-2 transition-colors shadow-2xs">
                                        <i class="ph-bold ph-cloud-arrow-up text-2xl"></i>
                                    </div>
                                    <span class="font-light text-sm text-slate-700 group-hover:text-orange-600 text-center">คลิกเพื่อเลือกไฟล์ หรือ ลากรูปภาพหน้าเอกสารโครงการมาวางที่นี่</span>
                                    <span class="text-xs text-slate-400 mt-1">รองรับไฟล์ <strong>JPG, JPEG, PNG, WebP</strong> (สามารถเลือกหลายรูปพร้อมกันได้)</span>
                                    <input type="file" name="proposal_images_files[]" id="proposal_images_files" multiple accept="image/jpeg,image/png,image/webp" class="hidden" onchange="previewSelectedProposalImages(this)">
                                </label>
                                
                                <div id="selectedProposalPreviewList" class="hidden mt-3 space-y-2">
                                    <span class="text-xs font-light text-orange-700 flex items-center gap-1">
                                        <i class="ph-fill ph-plus-circle"></i> รูปที่เลือกใหม่ (จะถูกเพิ่มเมื่อกดบันทึก):
                                    </span>
                                    <div id="selectedProposalThumbnails" class="grid grid-cols-2 sm:grid-cols-4 gap-3"></div>
                                </div>
                            </div>

                            <!-- Collapsible PDF Fallback Option -->
                            <div class="pt-2 border-t border-amber-200/60">
                                <button type="button" onclick="togglePdfSection()" class="text-xs font-light text-slate-500 hover:text-orange-600 flex items-center gap-1 transition-colors">
                                    <i class="ph-bold ph-caret-right transition-transform" id="pdfToggleIcon"></i>
                                    <span>ตัวเลือกเพิ่มเติม: แนบไฟล์เอกสาร PDF สำรอง</span>
                                    <?php if (!empty($val_project_doc) && file_exists('../../' . $val_project_doc)): ?>
                                        <span class="text-[10px] bg-emerald-100 text-emerald-700 px-1.5 py-0.2 rounded font-light ml-1">มีไฟล์ PDF แนบอยู่</span>
                                    <?php endif; ?>
                                </button>

                                <div id="pdfSectionContainer" class="hidden mt-3 p-4 bg-white/80 rounded-2xl border border-amber-200 space-y-3">
                                    <?php if (!empty($val_project_doc) && file_exists('../../' . $val_project_doc)): ?>
                                        <?php 
                                            $filePath = '../../' . $val_project_doc;
                                            $fileSizeKb = round(filesize($filePath) / 1024, 1);
                                            $fileSizeMb = round($fileSizeKb / 1024, 2);
                                            $sizeText = $fileSizeMb > 1 ? "{$fileSizeMb} MB" : "{$fileSizeKb} KB";
                                        ?>
                                        <div id="existingDocCard" class="p-3 bg-slate-50 rounded-xl border border-slate-200 flex items-center justify-between gap-3">
                                            <div class="flex items-center gap-2.5">
                                                <i class="ph-fill ph-file-pdf text-red-500 text-2xl"></i>
                                                <div>
                                                    <span class="font-light text-xs text-slate-800"><?= basename($val_project_doc) ?></span>
                                                    <span class="text-[10px] text-slate-400 block">(<?= $sizeText ?>)</span>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5">
                                                <a href="../../<?= htmlspecialchars($val_project_doc) ?>" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 bg-slate-200 hover:bg-slate-300 text-slate-700 font-light rounded-lg text-xs">ดู PDF</a>
                                                <button type="button" onclick="confirmDeleteDoc()" class="px-2.5 py-1 bg-red-100 hover:bg-red-200 text-red-700 font-light rounded-lg text-xs">ลบ PDF</button>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div id="uploadDocBox" class="<?= (!empty($val_project_doc) && file_exists('../../' . $val_project_doc)) ? 'hidden' : '' ?>">
                                        <input type="file" name="project_document_pdf" id="project_document_pdf" accept="application/pdf,.pdf" class="w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-light file:bg-orange-50 file:text-orange-700 hover:file:bg-orange-100 cursor-pointer">
                                    </div>
                                </div>
                            </div>

                        </div>

                        <!-- หมวดที่ 2: วัตถุประสงค์และขั้นตอน -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
                                <i class="ph-fill ph-target text-orange-500 text-lg"></i>
                                <h3 class="font-light text-slate-800 text-base">ส่วนที่ 2: วัตถุประสงค์และขั้นตอนการดำเนินงาน</h3>
                            </div>

                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">วัตถุประสงค์โครงการ <span class="text-red-500">*</span></label>
                                    <textarea name="objectives_text" id="objectives_text" rows="3" required class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none leading-relaxed"><?= htmlspecialchars($val_obj) ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">แผนการดำเนินงาน / ขั้นตอนการดำเนินงาน <span class="text-red-500">*</span></label>
                                    <textarea name="steps_text" id="steps_text" rows="4" required class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none leading-relaxed"><?= htmlspecialchars($val_steps) ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- หมวดที่ 3: ตัวชี้วัดความสำเร็จ (KPIs) -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
                                <i class="ph-fill ph-chart-line-up text-orange-500 text-lg"></i>
                                <h3 class="font-light text-slate-800 text-base">ส่วนที่ 3: ตัวชี้วัดความสำเร็จ (KPIs)</h3>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                
                                <!-- KPI 1: Attendees -->
                                <div class="p-4 bg-orange-50/50 border border-orange-100 rounded-2xl space-y-3">
                                    <span class="text-xs font-light text-orange-700 block">1. จำนวนผู้เข้าร่วม (คน)</span>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[11px] font-light text-slate-500 mb-0.5">เป้าหมาย</label>
                                            <input type="number" name="kpi_target_attendees" id="kpi_target_attendees" value="<?= $val_target_att ?>" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-sm font-light text-slate-800 focus:ring-1 focus:ring-orange-500 outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-light text-slate-500 mb-0.5">ผลจริง</label>
                                            <input type="number" name="kpi_actual_attendees" id="kpi_actual_attendees" value="<?= $val_actual_att ?>" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-sm font-light text-slate-800 focus:ring-1 focus:ring-orange-500 outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-light text-slate-500 mb-0.5">สถานะ</label>
                                        <select name="kpi_attendees_status" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-light text-slate-700 outline-none">
                                            <option value="achieved" <?= $val_att_status === 'achieved' ? 'selected' : '' ?>>บรรลุเป้าหมาย</option>
                                            <option value="not_achieved" <?= $val_att_status === 'not_achieved' ? 'selected' : '' ?>>ไม่บรรลุเป้าหมาย</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- KPI 2: Mean Score -->
                                <div class="p-4 bg-orange-50/50 border border-orange-100 rounded-2xl space-y-3">
                                    <span class="text-xs font-light text-orange-700 block">2. ค่าเฉลี่ยความพึงพอใจ (x̄)</span>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[11px] font-light text-slate-500 mb-0.5">เป้าหมาย</label>
                                            <input type="number" step="0.01" name="kpi_target_score" id="kpi_target_score" value="<?= $val_target_score ?>" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-sm font-light text-slate-800 focus:ring-1 focus:ring-orange-500 outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-light text-slate-500 mb-0.5">ผลจริง</label>
                                            <input type="number" step="0.01" name="kpi_actual_score" id="kpi_actual_score" value="<?= $val_actual_score ?>" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-sm font-light text-slate-800 focus:ring-1 focus:ring-orange-500 outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-light text-slate-500 mb-0.5">สถานะ</label>
                                        <select name="kpi_score_status" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-light text-slate-700 outline-none">
                                            <option value="achieved" <?= $val_score_status === 'achieved' ? 'selected' : '' ?>>บรรลุเป้าหมาย</option>
                                            <option value="not_achieved" <?= $val_score_status === 'not_achieved' ? 'selected' : '' ?>>ไม่บรรลุเป้าหมาย</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- KPI 3: Satisfaction Percent -->
                                <div class="p-4 bg-orange-50/50 border border-orange-100 rounded-2xl space-y-3">
                                    <span class="text-xs font-light text-orange-700 block">3. ร้อยละความพึงพอใจ (%)</span>
                                    <div class="grid grid-cols-2 gap-2">
                                        <div>
                                            <label class="block text-[11px] font-light text-slate-500 mb-0.5">เป้าหมาย</label>
                                            <input type="number" step="0.01" name="kpi_target_satisfaction" id="kpi_target_satisfaction" value="<?= $val_target_sat ?>" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-sm font-light text-slate-800 focus:ring-1 focus:ring-orange-500 outline-none">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-light text-slate-500 mb-0.5">ผลจริง</label>
                                            <input type="number" step="0.01" name="kpi_actual_satisfaction" id="kpi_actual_satisfaction" value="<?= $val_actual_sat ?>" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-sm font-light text-slate-800 focus:ring-1 focus:ring-orange-500 outline-none">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-light text-slate-500 mb-0.5">สถานะ</label>
                                        <select name="kpi_satisfaction_status" class="w-full px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-light text-slate-700 outline-none">
                                            <option value="achieved" <?= $val_sat_status === 'achieved' ? 'selected' : '' ?>>บรรลุเป้าหมาย</option>
                                            <option value="not_achieved" <?= $val_sat_status === 'not_achieved' ? 'selected' : '' ?>>ไม่บรรลุเป้าหมาย</option>
                                        </select>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- หมวดที่ 4: ข้อมูลผลผลิตและผลลัพธ์ -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
                                <i class="ph-fill ph-clipboard-text text-orange-500 text-lg"></i>
                                <h3 class="font-light text-slate-800 text-base">ส่วนที่ 4: ผลผลิต ผลลัพธ์ และงบประมาณ</h3>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">งบประมาณที่ได้รับอนุมัติ (บาท)</label>
                                    <input type="number" step="0.01" name="budget_allocated" id="budget_allocated" value="<?= $val_budget_alloc ?>" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none">
                                </div>
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">งบประมาณที่ใช้จ่ายจริง (บาท)</label>
                                    <input type="number" step="0.01" name="budget_spent" id="budget_spent" value="<?= $val_budget_spent ?>" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">ผลผลิต (Output) เป้าหมาย</label>
                                    <textarea name="output_target" id="output_target" rows="2" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none"><?= htmlspecialchars($val_output_target) ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">ผลผลิต (Output) ผลจริง</label>
                                    <textarea name="output_actual" id="output_actual" rows="2" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none"><?= htmlspecialchars($val_output_actual) ?></textarea>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">ผลลัพธ์ (Impact/Outcome) เป้าหมาย</label>
                                    <textarea name="impact_target" id="impact_target" rows="2" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none"><?= htmlspecialchars($val_impact_target) ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">ผลลัพธ์ (Impact/Outcome) ผลจริง</label>
                                    <textarea name="impact_actual" id="impact_actual" rows="2" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none"><?= htmlspecialchars($val_impact_actual) ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- หมวดที่ 5: ปัญหาอุปสรรคและข้อเสนอแนะ -->
                        <div class="space-y-4">
                            <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
                                <i class="ph-fill ph-warning-circle text-orange-500 text-lg"></i>
                                <h3 class="font-light text-slate-800 text-base">ส่วนที่ 5: ปัญหา อุปสรรค และแนวทางการพัฒนา</h3>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">ปัญหา อุปสรรค ในการดำเนินงาน</label>
                                    <textarea name="problems" id="problems" rows="3" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none leading-relaxed"><?= htmlspecialchars($val_problems) ?></textarea>
                                </div>
                                <div>
                                    <label class="block text-xs font-light text-slate-600 mb-1">แนวทางการพัฒนา / ข้อเสนอแนะ</label>
                                    <textarea name="suggestions" id="suggestions" rows="3" class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none leading-relaxed"><?= htmlspecialchars($val_suggestions) ?></textarea>
                                </div>
                                <div class="mt-4 pt-4 border-t border-slate-100 col-span-1 md:col-span-2">
                                    <label class="block text-xs font-light text-slate-600 mb-1">ตอนที่ ๓ ข้อเสนอแนะ (ภาคผนวก)</label>
                                    <p class="text-xs text-slate-500 mb-3 leading-relaxed">
                                        (เสนอแนะให้เพิ่มเติมหรือปรับเปลี่ยนวิธีดำเนินการประเมิน หรือส่วนประกอบที่เป็นจุดด้อย ข้อจำกัด หรือยังไม่ดีพอสำหรับการประเมินครั้งนี้ เช่น ปรับเปลี่ยนรูปแบบ (Model) ที่ใช้ในการประเมินขอบเขตการประเมินตัวแปรตัวบ่งชี้ หรือตัวชี้วัดแหล่งข้อมูล หรือกลุ่มผู้ให้ข้อมูล เครื่องมือ และวิธีการที่ใช้ในการเก็บรวบรวมข้อมูล การวิเคราะห์ข้อมูล และการนำเสนอผลการประเมิน)
                                    </p>
                                    
                                    <?php if (!empty($default_sugg_part3)): ?>
                                    <div class="mb-3 p-4 bg-blue-50/50 border border-blue-100 rounded-xl">
                                        <p class="text-xs font-light text-blue-800 mb-2 flex items-center gap-1.5"><i class="ph-fill ph-info"></i> ข้อมูลอ้างอิง: ข้อเสนอแนะดิบจากแบบสอบถาม</p>
                                        <div class="text-xs text-blue-700 whitespace-pre-wrap leading-relaxed"><?= htmlspecialchars($default_sugg_part3) ?></div>
                                    </div>
                                    <?php endif; ?>

                                    <textarea name="suggestions_part3" id="suggestions_part3" rows="6" placeholder="พิมพ์ข้อความสรุปข้อเสนอแนะที่นี่..." class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-light text-slate-800 focus:ring-2 focus:ring-orange-500 outline-none leading-relaxed"><?= htmlspecialchars($val_suggestions_part3) ?></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- หมวดที่ 6: แนบไฟล์ภาพถ่ายประมวลผลกิจกรรม (สำหรับภาคผนวก) -->
                        <div class="space-y-4 bg-slate-50/70 p-6 rounded-3xl border border-slate-200">
                            <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                                <div class="flex items-center gap-2">
                                    <i class="ph-fill ph-images text-orange-500 text-xl"></i>
                                    <div>
                                        <h3 class="font-light text-slate-800 text-base">ส่วนที่ 6: ภาพถ่ายประมวลผลกิจกรรม (สำหรับภาคผนวก)</h3>
                                        <p class="text-xs text-slate-500">แนบไฟล์ภาพถ่ายบรรยากาศการจัดกิจกรรม 4 ภาพ (จัดวาง 2x2 ในเล่มรายงานและไฟล์ Word)</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Auto-Fetch Section -->
                            <div class="p-4 bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-100/60 rounded-2xl relative overflow-hidden">
                                <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-blue-500/10 rounded-full blur-xl"></div>
                                <label class="block text-xs font-light text-blue-800 mb-2 flex items-center gap-1.5">
                                    <i class="ph-fill ph-magic-wand text-blue-600 text-base"></i> ดึงข้อมูลอัตโนมัติ (Auto-Fetch)
                                </label>
                                <div class="flex gap-2 relative z-10">
                                    <input type="url" id="auto-fetch-photo-url" placeholder="วางลิงก์ข่าว / เว็บไซต์กิจกรรมที่นี่..." class="flex-1 px-3.5 py-2.5 rounded-xl border border-blue-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-200 outline-none text-xs transition-all shadow-sm bg-white">
                                    <button type="button" onclick="fetchActivityImagesFromUrl()" id="fetchPhotoBtn" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-light rounded-xl whitespace-nowrap transition-all shadow-md shadow-blue-500/20 flex items-center gap-1.5 active:scale-95 text-xs">
                                        <i class="ph-bold ph-download-simple"></i> ดึงภาพ
                                    </button>
                                </div>
                                <p class="text-[11px] text-blue-600/80 mt-1.5 font-light">ระบบจะดึงรูปภาพจากลิงก์ข่าว/เว็บไซต์ มาใส่ช่องภาพที่ 1 - 4 ให้อัตโนมัติ (และสามารถคลิกเลือกภาพจากคลังด้านล่างได้)</p>

                                <!-- Gallery Picker (hidden until fetched) -->
                                <div id="fetchedPhotoGalleryContainer" class="hidden mt-3 pt-3 border-t border-blue-200/60">
                                    <span class="text-xs font-light text-blue-900 block mb-2">
                                        <i class="ph-fill ph-images text-blue-600"></i> คลังภาพที่ดึงได้ (คลิกภาพที่ต้องการเพื่อเลือกใส่ช่อง 1 - 4):
                                    </span>
                                    <div id="fetchedPhotoGallery" class="grid grid-cols-3 sm:grid-cols-6 gap-2"></div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                                <?php for($img_i = 0; $img_i < 4; $img_i++): ?>
                                    <?php $imgVal = $val_appendix_images[$img_i] ?? ''; ?>
                                    <div class="p-3.5 bg-white border border-slate-200 rounded-2xl space-y-2.5 shadow-2xs group hover:border-orange-400 transition-all" id="appendix_slot_<?= $img_i ?>">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-light text-slate-700">ภาพที่ <?= $img_i + 1 ?></span>
                                            <?php if (!empty($imgVal)): ?>
                                                <span class="text-[10px] bg-emerald-100 text-emerald-700 px-2 py-0.5 rounded-md font-light">มีรูปแล้ว</span>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Hidden input to preserve existing image path -->
                                        <input type="hidden" name="existing_report_images[<?= $img_i ?>]" id="existing_img_<?= $img_i ?>" value="<?= htmlspecialchars($imgVal) ?>">

                                        <!-- Thumbnail Box -->
                                        <div class="aspect-[4/3] bg-slate-100 rounded-xl overflow-hidden flex items-center justify-center text-slate-400 relative border border-slate-100">
                                            <img id="preview_img_<?= $img_i ?>" src="<?= !empty($imgVal) ? (strpos($imgVal, 'http') === 0 ? $imgVal : '../../' . $imgVal) : '' ?>" class="w-full h-full object-cover <?= empty($imgVal) ? 'hidden' : '' ?>">
                                            <div id="placeholder_img_<?= $img_i ?>" class="flex flex-col items-center justify-center text-slate-400 <?= !empty($imgVal) ? 'hidden' : '' ?>">
                                                <i class="ph-duotone ph-image text-3xl mb-1"></i>
                                                <span class="text-[11px] font-light text-slate-400">ยังไม่มีรูป</span>
                                            </div>
                                        </div>

                                        <!-- Actions -->
                                        <div class="space-y-1.5">
                                            <label class="w-full px-2.5 py-1.5 bg-orange-50 hover:bg-orange-100 text-orange-700 rounded-lg text-xs font-light flex items-center justify-center gap-1 cursor-pointer transition-colors">
                                                <i class="ph-bold ph-camera"></i>
                                                <span><?= !empty($imgVal) ? 'เปลี่ยนรูป' : 'แนบไฟล์รูป' ?></span>
                                                <input type="file" name="appendix_photo_files[<?= $img_i ?>]" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="previewAppendixPhoto(this, <?= $img_i ?>)">
                                            </label>

                                            <?php if (!empty($imgVal)): ?>
                                                <button type="button" onclick="removeAppendixPhoto(<?= $img_i ?>)" class="w-full px-2 py-1 text-red-500 hover:text-red-700 hover:bg-red-50 rounded-lg text-[11px] font-light transition-colors">
                                                    <i class="ph-bold ph-trash"></i> ลบรูปนี้
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                    </div>

                    <!-- Form Footer Buttons -->
                    <div class="p-6 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <span class="text-xs text-slate-500 font-light">บันทึกข้อมูลแล้วสามารถกดเปิดพิมพ์เล่มรายงานได้ทันที</span>
                        
                        <div class="flex items-center gap-3 w-full sm:w-auto">
                            <a href="./" class="w-full sm:w-auto px-5 py-3 bg-white hover:bg-slate-100 text-slate-700 font-light rounded-2xl border border-slate-200 text-center transition-all text-sm">ยกเลิก</a>
                            <button type="submit" class="w-full sm:w-auto px-8 py-3 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-light rounded-2xl shadow-md hover:shadow-lg transition-all active:scale-95 text-center text-sm flex items-center justify-center gap-2">
                                <i class="ph-bold ph-floppy-disk text-lg"></i> บันทึกข้อมูลรายงาน
                            </button>
                        </div>
                    </div>

                </form>

            </div>
        </main>
    </div>

    <script>
        // DataTransfer object for maintaining staged proposal images
        let selectedProposalDataTransfer = new DataTransfer();

        function previewSelectedProposalImages(input) {
            if (!input.files || input.files.length === 0) {
                return;
            }

            Array.from(input.files).forEach(file => {
                if (file.type.startsWith('image/')) {
                    let exists = false;
                    for (let i = 0; i < selectedProposalDataTransfer.items.length; i++) {
                        const existingFile = selectedProposalDataTransfer.items[i].getAsFile();
                        if (existingFile && existingFile.name === file.name && existingFile.size === file.size) {
                            exists = true;
                            break;
                        }
                    }
                    if (!exists) {
                        selectedProposalDataTransfer.items.add(file);
                    }
                }
            });

            input.files = selectedProposalDataTransfer.files;
            renderProposalThumbnails();
        }

        function renderProposalThumbnails() {
            const previewContainer = document.getElementById('selectedProposalPreviewList');
            const thumbGrid = document.getElementById('selectedProposalThumbnails');
            const input = document.getElementById('proposal_images_files');
            
            if (!previewContainer || !thumbGrid) return;
            
            thumbGrid.innerHTML = '';
            
            if (selectedProposalDataTransfer.files.length === 0) {
                previewContainer.classList.add('hidden');
                return;
            }

            previewContainer.classList.remove('hidden');

            Array.from(selectedProposalDataTransfer.files).forEach((file, index) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const sizeKb = (file.size / 1024).toFixed(1);
                    const card = document.createElement('div');
                    card.className = 'relative bg-white p-2 border border-orange-200 rounded-xl shadow-2xs group';
                    card.innerHTML = `
                        <div class="aspect-[3/4] bg-slate-100 rounded-lg overflow-hidden relative">
                            <img src="${e.target.result}" class="w-full h-full object-cover">
                            <span class="absolute top-1 left-1 px-1.5 py-0.5 bg-orange-600 text-white text-[10px] font-light rounded shadow-xs">
                                ใหม่ #${index + 1}
                            </span>
                            <button type="button" onclick="removeSelectedProposalFile(${index})" class="absolute top-1 right-1 w-6 h-6 bg-red-600 hover:bg-red-700 text-white rounded-full flex items-center justify-center shadow-md transition-all text-xs font-light cursor-pointer" title="ยกเลิกรูปนี้">
                                &times;
                            </button>
                        </div>
                        <div class="mt-1.5">
                            <p class="text-[11px] font-light text-slate-700 truncate" title="${file.name}">${file.name}</p>
                            <p class="text-[10px] text-slate-400 font-light">${sizeKb} KB</p>
                        </div>
                    `;
                    thumbGrid.appendChild(card);
                };
                reader.readAsDataURL(file);
            });
        }

        function removeSelectedProposalFile(index) {
            const newDt = new DataTransfer();
            Array.from(selectedProposalDataTransfer.files).forEach((file, i) => {
                if (i !== index) {
                    newDt.items.add(file);
                }
            });
            selectedProposalDataTransfer = newDt;
            const input = document.getElementById('proposal_images_files');
            if (input) {
                input.files = selectedProposalDataTransfer.files;
            }
            renderProposalThumbnails();
        }

        function removeExistingProposalImage(idx) {
            Swal.fire({
                title: 'ต้องการลบหน้าเอกสารนี้?',
                text: 'เมื่อกดบันทึกข้อมูล รูปภาพหน้านี้จะถูกลบออกจากเล่มรายงาน',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ลบหน้านี้',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    const card = document.getElementById('proposal_card_' + idx);
                    if (card) {
                        card.remove();
                    }
                    const remaining = document.querySelectorAll('.proposal-card');
                    if (remaining.length === 0) {
                        const container = document.getElementById('proposalImagesContainer');
                        if (container) container.innerHTML = '';
                    }
                }
            });
        }

        function viewFullImage(src, title) {
            const fullUrl = src.startsWith('http') ? src : '../../' + src;
            Swal.fire({
                title: title || 'รูปภาพเอกสาร',
                imageUrl: fullUrl,
                imageAlt: title,
                showConfirmButton: false,
                showCloseButton: true,
                width: 'auto',
                customClass: {
                    popup: 'rounded-3xl p-4',
                    image: 'max-h-[80vh] object-contain rounded-2xl'
                }
            });
        }

        function togglePdfSection() {
            const container = document.getElementById('pdfSectionContainer');
            const icon = document.getElementById('pdfToggleIcon');
            if (container) {
                const isHidden = container.classList.toggle('hidden');
                if (icon) {
                    if (isHidden) {
                        icon.classList.remove('rotate-90');
                    } else {
                        icon.classList.add('rotate-90');
                    }
                }
            }
        }

        function previewAppendixPhoto(input, slotIdx) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                if (!file.type.startsWith('image/')) {
                    Swal.fire({
                        icon: 'error',
                        title: 'ไฟล์ไม่ถูกต้อง',
                        text: 'กรุณาเลือกไฟล์รูปภาพ (JPG, PNG, WebP) เท่านั้น'
                    });
                    input.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    const previewImg = document.getElementById('preview_img_' + slotIdx);
                    const placeholder = document.getElementById('placeholder_img_' + slotIdx);
                    if (previewImg) {
                        previewImg.src = e.target.result;
                        previewImg.classList.remove('hidden');
                    }
                    if (placeholder) {
                        placeholder.classList.add('hidden');
                    }
                };
                reader.readAsDataURL(file);
            }
        }

        function removeAppendixPhoto(slotIdx) {
            Swal.fire({
                title: 'ต้องการลบภาพนี้?',
                text: 'ภาพถ่ายกิจกรรมในช่องนี้จะถูกนำออกเมื่อกดบันทึกข้อมูล',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ลบรูปภาพ',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    const existingInput = document.getElementById('existing_img_' + slotIdx);
                    if (existingInput) existingInput.value = '';
                    
                    const previewImg = document.getElementById('preview_img_' + slotIdx);
                    const placeholder = document.getElementById('placeholder_img_' + slotIdx);
                    if (previewImg) {
                        previewImg.src = '';
                        previewImg.classList.add('hidden');
                    }
                    if (placeholder) {
                        placeholder.classList.remove('hidden');
                    }
                }
            });
        }

        let fetchedGalleryImages = [];

        async function fetchActivityImagesFromUrl() {
            const urlInput = document.getElementById('auto-fetch-photo-url');
            const url = urlInput ? urlInput.value.trim() : '';
            if (!url) {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณาระบุลิงก์',
                    text: 'กรุณาวางลิงก์ข่าวหรือเว็บไซต์กิจกรรมที่ต้องการดึงรูปภาพก่อนครับ'
                });
                return;
            }

            const btn = document.getElementById('fetchPhotoBtn');
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="ph-bold ph-spinner-gap animate-spin"></i> กำลังดึงภาพ...';
            btn.disabled = true;

            try {
                const fd = new FormData();
                fd.append('action', 'fetchWebImages');
                fd.append('url', url);
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                const res = await fetch('../../api/index.php', { method: 'POST', body: fd });
                const result = await res.json();

                if (result.success && result.images && result.images.length > 0) {
                    fetchedGalleryImages = result.images;
                    renderFetchedGallery();

                    let filledCount = 0;
                    for (let slot = 0; slot < 4 && filledCount < result.images.length; slot++) {
                        const existingInput = document.getElementById('existing_img_' + slot);
                        if (existingInput && (!existingInput.value || existingInput.value === '')) {
                            assignFetchedImageToSlot(result.images[filledCount], slot, false);
                            filledCount++;
                        }
                    }

                    Swal.fire({
                        icon: 'success',
                        title: 'ดึงรูปภาพสำเร็จ!',
                        text: `พบรูปภาพทั้งหมด ${result.images.length} ภาพ` + (filledCount > 0 ? ` และใส่ในช่องว่างให้อัตโนมัติ ${filledCount} ภาพ` : ''),
                        timer: 2500,
                        showConfirmButton: false
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ไม่พบรูปภาพ',
                        text: result.message || 'ไม่พบรูปภาพกิจกรรมที่ใช้งานได้จากลิงก์ที่ระบุ กรุณาลองลิงก์อื่น'
                    });
                }
            } catch (e) {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: 'ไม่สามารถเชื่อมต่อเพื่อดึงรูปภาพได้'
                });
            } finally {
                btn.innerHTML = originalHtml;
                btn.disabled = false;
            }
        }

        function renderFetchedGallery() {
            const container = document.getElementById('fetchedPhotoGalleryContainer');
            const grid = document.getElementById('fetchedPhotoGallery');
            if (!container || !grid) return;

            grid.innerHTML = '';
            fetchedGalleryImages.forEach((imgSrc, idx) => {
                const div = document.createElement('div');
                div.className = 'relative aspect-[4/3] bg-slate-100 rounded-xl overflow-hidden border-2 border-slate-200 hover:border-orange-500 cursor-pointer group transition-all shadow-xs';
                div.innerHTML = `
                    <img src="${imgSrc}" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center p-1 text-center">
                        <span class="text-[10px] font-light text-white bg-orange-600 px-2 py-0.5 rounded-full shadow mb-1">เลือกภาพนี้</span>
                        <div class="flex gap-1">
                            <button type="button" onclick="event.stopPropagation(); assignFetchedImageToSlot('${imgSrc}', 0, true)" class="w-6 h-6 bg-white text-slate-800 rounded text-xs font-light hover:bg-orange-500 hover:text-white shadow">1</button>
                            <button type="button" onclick="event.stopPropagation(); assignFetchedImageToSlot('${imgSrc}', 1, true)" class="w-6 h-6 bg-white text-slate-800 rounded text-xs font-light hover:bg-orange-500 hover:text-white shadow">2</button>
                            <button type="button" onclick="event.stopPropagation(); assignFetchedImageToSlot('${imgSrc}', 2, true)" class="w-6 h-6 bg-white text-slate-800 rounded text-xs font-light hover:bg-orange-500 hover:text-white shadow">3</button>
                            <button type="button" onclick="event.stopPropagation(); assignFetchedImageToSlot('${imgSrc}', 3, true)" class="w-6 h-6 bg-white text-slate-800 rounded text-xs font-light hover:bg-orange-500 hover:text-white shadow">4</button>
                        </div>
                    </div>
                `;
                div.onclick = () => {
                    let targetSlot = 0;
                    for (let s = 0; s < 4; s++) {
                        const existing = document.getElementById('existing_img_' + s);
                        if (!existing || !existing.value) {
                            targetSlot = s;
                            break;
                        }
                    }
                    assignFetchedImageToSlot(imgSrc, targetSlot, true);
                };
                grid.appendChild(div);
            });
            container.classList.remove('hidden');
        }

        function assignFetchedImageToSlot(imgSrc, slotIdx, showNotify = true) {
            const previewImg = document.getElementById('preview_img_' + slotIdx);
            const placeholder = document.getElementById('placeholder_img_' + slotIdx);
            const existingInput = document.getElementById('existing_img_' + slotIdx);

            if (existingInput) {
                existingInput.value = imgSrc;
            }
            if (previewImg) {
                previewImg.src = imgSrc;
                previewImg.classList.remove('hidden');
            }
            if (placeholder) {
                placeholder.classList.add('hidden');
            }

            if (showNotify) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: `ใส่ภาพในช่องที่ ${slotIdx + 1} เรียบร้อยแล้ว`,
                    showConfirmButton: false,
                    timer: 1800
                });
            }
        }


        function autoSyncStats() {
            Swal.fire({
                title: 'ดึงข้อมูลสถิติล่าสุด?',
                text: 'ระบบจะอัปเดตจำนวนผู้เข้าร่วม, ค่าเฉลี่ย x̄, และร้อยละความพึงพอใจจากฐานข้อมูลกิจกรรมจริงให้ทันที',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#f97316',
                confirmButtonText: 'ดึงข้อมูลทันที',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('kpi_actual_attendees').value = '<?= $stats['total_attendees'] ?>';
                    document.getElementById('kpi_actual_score').value = '<?= $stats['overall_mean'] ?>';
                    document.getElementById('kpi_actual_satisfaction').value = '<?= $calc_sat_percent ?>';
                    syncAttendees('actual');

                    const scoreTarget = parseFloat(document.getElementById('kpi_target_score')?.value) || 3.51;
                    const scoreStatusSelect = document.querySelector('select[name="kpi_score_status"]');
                    if (scoreStatusSelect) {
                        scoreStatusSelect.value = (parseFloat('<?= $stats['overall_mean'] ?>') >= scoreTarget) ? 'achieved' : 'not_achieved';
                    }

                    const satTarget = parseFloat(document.getElementById('kpi_target_satisfaction')?.value) || 80.00;
                    const satStatusSelect = document.querySelector('select[name="kpi_satisfaction_status"]');
                    if (satStatusSelect) {
                        satStatusSelect.value = (parseFloat('<?= $calc_sat_percent ?>') >= satTarget) ? 'achieved' : 'not_achieved';
                    }

                    document.getElementById('impact_actual').value = 'นักศึกษาที่เข้าร่วมโครงการมีความพึงพอใจในระดับ<?= $stats['overall_level'] ?> (ค่าเฉลี่ย <?= $stats['overall_mean'] ?>) และสามารถนำความรู้ไปต่อยอดได้จริง';
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'ดึงข้อมูลสำเร็จ!',
                        text: 'ข้อมูลสถิติได้รับการอัปเดตลงฟอร์มเรียบร้อยแล้ว อย่าลืมกดบันทึกข้อมูลครับ',
                        timer: 2000,
                        showConfirmButton: false
                    });
                }
            });
        }

        function previewSelectedDoc(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                if (file.type !== 'application/pdf' && !file.name.endsWith('.pdf')) {
                    Swal.fire({
                        icon: 'error',
                        title: 'รูปแบบไฟล์ไม่ถูกต้อง',
                        text: 'กรุณาเลือกไฟล์เอกสาร .pdf เท่านั้น'
                    });
                    input.value = '';
                    return;
                }

                const sizeKb = (file.size / 1024).toFixed(1);
                const sizeMb = (sizeKb / 1024).toFixed(2);
                const sizeText = sizeMb > 1 ? `${sizeMb} MB` : `${sizeKb} KB`;

                document.getElementById('selectedDocName').textContent = file.name;
                document.getElementById('selectedDocSize').textContent = `(${sizeText})`;
                document.getElementById('selectedDocPreview').classList.remove('hidden');
            }
        }

        function cancelDocSelect() {
            const input = document.getElementById('project_document_pdf');
            if (input) input.value = '';
            document.getElementById('selectedDocPreview').classList.add('hidden');
        }

        function confirmDeleteDoc() {
            Swal.fire({
                title: 'ต้องการลบ / เปลี่ยนไฟล์นี้?',
                text: 'เมื่อยืนยันแล้ว สามารถเลือกอัปโหลดไฟล์สำเนาโครงการ PDF ฉบับใหม่ได้',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'ใช่, ต้องการเปลี่ยนไฟล์',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete_project_doc').value = '1';
                    const existingCard = document.getElementById('existingDocCard');
                    if (existingCard) existingCard.classList.add('hidden');
                    document.getElementById('uploadDocBox').classList.remove('hidden');
                }
            });
        }

        function confirmDeleteSig(type) {
            Swal.fire({
                title: 'ต้องการลบลายเซ็นนี้?',
                text: 'เมื่อยืนยันแล้ว ระบบจะลบลายเซ็นปัจจุบันออกเมื่อกดบันทึกข้อมูล',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'ใช่, ต้องการลบ',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    if (type === 'responsible') {
                        document.getElementById('delete_responsible_sig').value = '1';
                        const box = document.getElementById('respSigBox');
                        if (box) box.classList.add('hidden');
                        const uploadBox = document.getElementById('uploadRespSigBox');
                        if (uploadBox) uploadBox.classList.remove('hidden');
                    } else if (type === 'dean') {
                        document.getElementById('delete_dean_sig').value = '1';
                        const box = document.getElementById('deanSigBox');
                        if (box) box.classList.add('hidden');
                        const uploadBox = document.getElementById('uploadDeanSigBox');
                        if (uploadBox) uploadBox.classList.remove('hidden');
                    }
                }
            });
        }

        // Setup Drag & Drop Listeners
        document.addEventListener('DOMContentLoaded', () => {
            const dropArea = document.getElementById('proposalDropArea');
            const input = document.getElementById('proposal_images_files');
            
            if (dropArea && input) {
                ['dragenter', 'dragover'].forEach(eventName => {
                    dropArea.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        dropArea.classList.add('border-orange-500', 'bg-orange-50/50');
                    }, false);
                });

                ['dragleave', 'drop'].forEach(eventName => {
                    dropArea.addEventListener(eventName, (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        dropArea.classList.remove('border-orange-500', 'bg-orange-50/50');
                    }, false);
                });

                dropArea.addEventListener('drop', (e) => {
                    const dt = e.dataTransfer;
                    if (dt && dt.files && dt.files.length > 0) {
                        Array.from(dt.files).forEach(file => {
                            if (file.type.startsWith('image/')) {
                                selectedProposalDataTransfer.items.add(file);
                            }
                        });
                        input.files = selectedProposalDataTransfer.files;
                        renderProposalThumbnails();
                    }
                }, false);
            }
        });
    
    
    
// ระบบเชื่อมโยงจำนวนผู้เข้าร่วมอัตโนมัติ (KPI Attendees -> Output Target/Actual & Status)
function syncAttendees(source) {
    const targetInput = document.getElementById('kpi_target_attendees');
    const actualInput = document.getElementById('kpi_actual_attendees');
    const statusSelect = document.querySelector('select[name="kpi_attendees_status"]');
    const outTarget = document.getElementById('output_target');
    const outActual = document.getElementById('output_actual');

    if (!targetInput || !actualInput) return;

    const targetVal = parseInt(targetInput.value) || 0;
    const actualVal = parseInt(actualInput.value) || 0;

    // อัปเดตสถานะอัตโนมัติ
    if (statusSelect && targetVal > 0) {
        statusSelect.value = (actualVal >= targetVal) ? 'achieved' : 'not_achieved';
    }

    // อัปเดตข้อความ Output เป้าหมาย
    if (outTarget) {
        if (!outTarget.value.trim() || outTarget.value.includes('เข้าร่วมกิจกรรมจำนวนไม่น้อยกว่า')) {
            outTarget.value = `นักศึกษาคณะเทคโนโลยีดิจิทัลเข้าร่วมกิจกรรมจำนวนไม่น้อยกว่า ${targetVal} คน`;
        } else {
            outTarget.value = outTarget.value.replace(/(\d+)(\s*คน)/g, `${targetVal}$2`);
        }
    }

    // อัปเดตข้อความ Output ผลจริง และคำนวณร้อยละ
    if (outActual) {
        const pct = targetVal > 0 ? ((actualVal / targetVal) * 100).toFixed(2) : '100';
        const pctStr = pct.endsWith('.00') ? parseInt(pct) : pct;
        if (!outActual.value.trim() || outActual.value.includes('มีนักศึกษาเข้าร่วมกิจกรรมและผ่านการเช็คชื่อจริงจำนวน')) {
            outActual.value = `มีนักศึกษาเข้าร่วมกิจกรรมและผ่านการเช็คชื่อจริงจำนวน ${actualVal} คน คิดเป็นร้อยละ ${pctStr} ของเป้าหมาย`;
        } else {
            outActual.value = outActual.value.replace(/(จำนวน\s*)\d+(\s*คน)/g, `$1${actualVal}$2`)
                                             .replace(/(คิดเป็นร้อยละ\s*)\d+(\.\d+)?/g, `$1${pctStr}`);
        }
    }
}

['input', 'change'].forEach(evt => {
    document.getElementById('kpi_target_attendees')?.addEventListener(evt, () => syncAttendees('target'));
    document.getElementById('kpi_actual_attendees')?.addEventListener(evt, () => syncAttendees('actual'));
});

</script>
</body>
</html>

<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';

// Ensure template_key and template_name columns exist
try {
    $cols = $pdo->query("SHOW COLUMNS FROM evaluation_defaults")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('template_key', $cols)) {
        $pdo->exec("ALTER TABLE evaluation_defaults ADD COLUMN template_key VARCHAR(50) NOT NULL DEFAULT 'standard_13' AFTER id");
    }
    if (!in_array('template_name', $cols)) {
        $pdo->exec("ALTER TABLE evaluation_defaults ADD COLUMN template_name VARCHAR(150) NOT NULL DEFAULT 'แม่แบบที่ 1: โครงการ/กิจกรรมทั่วไป (13 ข้อ)' AFTER template_key");
    }
} catch (Exception $e) {}

$selectedKey = trim($_GET['template'] ?? $_POST['template_key'] ?? '');

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    if ($action === 'set_default') {
        $targetKey = trim($_POST['template_key'] ?? '');
        if ($targetKey !== '') {
            try {
                $pdo->beginTransaction();
                $pdo->exec("UPDATE evaluation_defaults SET is_active = 0");
                $stmtSet = $pdo->prepare("UPDATE evaluation_defaults SET is_active = 1 WHERE template_key = ?");
                $stmtSet->execute([$targetKey]);
                $pdo->commit();
                $selectedKey = $targetKey;
                $success = "ตั้งค่าแม่แบบเริ่มต้นสำหรับกิจกรรมใหม่เรียบร้อยแล้ว";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "เกิดข้อผิดพลาด: " . $e->getMessage();
            }
        }
    } elseif ($action === 'delete_template') {
        $targetKey = trim($_POST['template_key'] ?? '');
        if ($targetKey !== '' && !in_array($targetKey, ['standard_13', 'seminar_11'])) {
            try {
                $pdo->beginTransaction();
                $stmtDel = $pdo->prepare("DELETE FROM evaluation_defaults WHERE template_key = ?");
                $stmtDel->execute([$targetKey]);

                // Ensure at least one template is active
                $activeCnt = (int)$pdo->query("SELECT COUNT(*) FROM evaluation_defaults WHERE is_active = 1")->fetchColumn();
                if ($activeCnt === 0) {
                    $pdo->exec("UPDATE evaluation_defaults SET is_active = 1 WHERE template_key = 'standard_13'");
                }
                $pdo->commit();
                $selectedKey = 'standard_13';
                $success = "ลบแม่แบบเรียบร้อยแล้ว";
            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "เกิดข้อผิดพลาด: " . $e->getMessage();
            }
        }
    } elseif ($action === 'save') {
        $tKey = trim($_POST['template_key'] ?? '');
        $tName = trim($_POST['template_name'] ?? '');
        $categories = $_POST['categories'] ?? [];
        $questions = $_POST['questions'] ?? [];
        $setAsDefault = isset($_POST['set_as_default']) && $_POST['set_as_default'] === '1';

        if ($tKey === '' || $tKey === 'new') {
            $tKey = 'custom_' . time();
        }
        if ($tName === '') {
            $tName = 'แม่แบบกำหนดเอง';
        }

        try {
            $pdo->beginTransaction();

            // Check if this template was previously active
            $stmtWasActive = $pdo->prepare("SELECT MAX(is_active) FROM evaluation_defaults WHERE template_key = ?");
            $stmtWasActive->execute([$tKey]);
            $wasActive = (int)$stmtWasActive->fetchColumn() === 1;
            $makeActive = ($setAsDefault || $wasActive) ? 1 : 0;

            if ($makeActive === 1) {
                $pdo->exec("UPDATE evaluation_defaults SET is_active = 0");
            }

            // Remove old rows of this template_key
            $stmtDel = $pdo->prepare("DELETE FROM evaluation_defaults WHERE template_key = ?");
            $stmtDel->execute([$tKey]);

            $stmtIns = $pdo->prepare("INSERT INTO evaluation_defaults (template_key, template_name, category, question_text, order_num, is_active) VALUES (?, ?, ?, ?, ?, ?)");

            $order = 1;
            for ($i = 0; $i < count($categories); $i++) {
                $cat = trim($categories[$i] ?? '');
                $text = trim($questions[$i] ?? '');
                if ($cat !== '' && $text !== '') {
                    $stmtIns->execute([$tKey, $tName, $cat, $text, $order, $makeActive]);
                    $order++;
                }
            }

            $pdo->commit();
            $selectedKey = $tKey;
            $success = "บันทึกข้อมูลแม่แบบ \"" . $tName . "\" เรียบร้อยแล้ว";
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "เกิดข้อผิดพลาด: " . $e->getMessage();
        }
    }
}

// Fetch all templates
$stmtAll = $pdo->query("SELECT * FROM evaluation_defaults ORDER BY order_num ASC, id ASC");
$allRows = $stmtAll ? $stmtAll->fetchAll(PDO::FETCH_ASSOC) : [];

$templates = [];
$activeDefaultKey = '';
foreach ($allRows as $row) {
    $k = !empty($row['template_key']) ? $row['template_key'] : 'standard_13';
    $n = !empty($row['template_name']) ? $row['template_name'] : 'แม่แบบที่ 1: โครงการ/กิจกรรมทั่วไป (13 ข้อ)';
    if (!isset($templates[$k])) {
        $templates[$k] = [
            'template_key' => $k,
            'template_name' => $n,
            'is_active' => 0,
            'questions' => []
        ];
    }
    if ((int)($row['is_active'] ?? 0) === 1) {
        $templates[$k]['is_active'] = 1;
        $activeDefaultKey = $k;
    }
    $templates[$k]['questions'][] = $row;
}

$isNewMode = ($selectedKey === 'new');
if (!$isNewMode) {
    if ($selectedKey === '' || !isset($templates[$selectedKey])) {
        $selectedKey = $activeDefaultKey !== '' ? $activeDefaultKey : (array_key_first($templates) ?: 'standard_13');
    }
}

$currentTemplate = $isNewMode ? [
    'template_key' => 'new',
    'template_name' => '',
    'is_active' => 0,
    'questions' => [
        ['category' => 'ด้านเนื้อหาและประโยชน์ที่ได้รับ', 'question_text' => '1. เนื้อหากิจกรรมมีประโยชน์ต่อการเรียนรู้']
    ]
] : ($templates[$selectedKey] ?? [
    'template_key' => 'standard_13',
    'template_name' => 'แม่แบบที่ 1: โครงการ/กิจกรรมทั่วไป (13 ข้อ)',
    'is_active' => 1,
    'questions' => []
]);

$defaults = $currentTemplate['questions'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าแม่แบบประเมิน | Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden relative w-full h-full min-w-0">
        <!-- Mobile & Tablet Header -->
        <header class="md:hidden bg-slate-900 text-white p-3.5 sm:p-4 flex justify-between items-center z-20 shadow-sm shrink-0">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-800 text-slate-200 rounded-xl hover:bg-slate-700 transition-colors focus:outline-none" aria-label="Open Menu">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div>
                    <h1 class="text-base sm:text-lg font-black text-white leading-tight">DIGIT<span class="text-blue-400">.ADMIN</span></h1>
                    <p class="text-[10px] text-slate-400 font-medium">แม่แบบประเมิน</p>
                </div>
            </div>
            <a href="../logout.php" class="p-2 bg-red-500/90 hover:bg-red-600 text-white rounded-xl transition-colors flex items-center justify-center" title="ออกจากระบบ"><i class="ph-bold ph-sign-out text-base"></i></a>
        </header>

        <!-- Main Body -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-3.5 sm:p-6 lg:p-8 2xl:p-10">
            <div class="max-w-5xl xl:max-w-6xl 2xl:max-w-7xl 3xl:max-w-[1600px] mx-auto space-y-5 sm:space-y-6 lg:space-y-8">
                
                <!-- Page Title -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-blue-600 text-xs sm:text-sm font-bold mb-2">
                            <i class="ph-bold ph-clipboard-text"></i> Evaluation Templates
                        </div>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight">ตั้งค่าแม่แบบประเมิน</h1>
                        <p class="text-slate-500 font-medium text-xs sm:text-sm lg:text-base mt-1">จัดการข้อคำถามตั้งต้นที่จะถูกใช้งานเมื่อมีการสร้างกิจกรรมใหม่ หรือเลือกสลับแม่แบบได้ตามประเภทกิจกรรม</p>
                    </div>
                    <a href="?template=new" class="px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white font-bold rounded-xl text-xs sm:text-sm transition-all flex items-center justify-center gap-2 shrink-0 shadow-sm">
                        <i class="ph-bold ph-plus-circle text-base"></i>
                        <span>สร้างแม่แบบใหม่</span>
                    </a>
                </div>
                
                <?php if (isset($success)): ?>
                <div class="bg-emerald-50 text-emerald-800 p-4 rounded-2xl border border-emerald-200 flex items-center gap-3 text-xs sm:text-sm font-semibold shadow-2xs">
                    <i class="ph-fill ph-check-circle text-xl text-emerald-600 shrink-0"></i> <?= htmlspecialchars($success) ?>
                </div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                <div class="bg-rose-50 text-rose-800 p-4 rounded-2xl border border-rose-200 flex items-center gap-3 text-xs sm:text-sm font-semibold shadow-2xs">
                    <i class="ph-fill ph-warning-circle text-xl text-rose-600 shrink-0"></i> <?= htmlspecialchars($error) ?>
                </div>
                <?php endif; ?>

                <!-- Template Selector Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <?php foreach ($templates as $tKey => $tpl): 
                        $isSelected = (!$isNewMode && $selectedKey === $tKey);
                        $isDefault = ((int)$tpl['is_active'] === 1);
                        $qCount = count($tpl['questions']);
                    ?>
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border transition-all flex flex-col justify-between gap-4 <?= $isSelected ? 'border-blue-500 ring-2 ring-blue-500/10 shadow-md' : 'border-slate-200 hover:border-slate-300 shadow-2xs' ?>">
                        <div class="flex items-start justify-between gap-3">
                            <a href="?template=<?= urlencode($tKey) ?>" class="flex items-start gap-3 flex-1 min-w-0 group">
                                <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 <?= $isSelected ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 group-hover:bg-blue-50 group-hover:text-blue-600' ?> transition-colors">
                                    <i class="ph-bold <?= $tKey === 'seminar_11' ? 'ph-presentation-chart' : 'ph-list-checks' ?> text-xl"></i>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <h3 class="text-sm sm:text-base font-bold text-slate-900 group-hover:text-blue-600 transition-colors truncate">
                                            <?= htmlspecialchars($tpl['template_name']) ?>
                                        </h3>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">
                                            <i class="ph-bold ph-list-numbers"></i> <?= $qCount ?> ข้อคำถาม
                                        </span>
                                        <?php if ($isDefault): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 font-bold">
                                            <i class="ph-fill ph-check-circle"></i> ค่าเริ่มต้นเมื่อสร้างกิจกรรมใหม่
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-slate-100">
                            <a href="?template=<?= urlencode($tKey) ?>" class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all inline-flex items-center gap-1.5 <?= $isSelected ? 'bg-blue-50 text-blue-600' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' ?>">
                                <i class="ph-bold ph-pencil-simple"></i>
                                <span><?= $isSelected ? 'กำลังแก้ไขแม่แบบนี้' : 'ดู / แก้ไขข้อคำถาม' ?></span>
                            </a>

                            <div class="flex items-center gap-2">
                                <?php if (!$isDefault): ?>
                                <form method="POST" class="inline">
                                    <input type="hidden" name="action" value="set_default">
                                    <input type="hidden" name="template_key" value="<?= htmlspecialchars($tKey) ?>">
                                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 text-xs font-bold transition-all inline-flex items-center gap-1.5">
                                        <i class="ph-bold ph-star"></i>
                                        <span>ตั้งเป็นค่าเริ่มต้น</span>
                                    </button>
                                </form>
                                <?php endif; ?>

                                <?php if (!in_array($tKey, ['standard_13', 'seminar_11'])): ?>
                                <form method="POST" class="inline" onsubmit="return confirm('ยืนยันการลบแม่แบบนี้?');">
                                    <input type="hidden" name="action" value="delete_template">
                                    <input type="hidden" name="template_key" value="<?= htmlspecialchars($tKey) ?>">
                                    <button type="submit" class="p-2 rounded-xl bg-red-50 hover:bg-red-600 text-red-500 hover:text-white text-xs font-bold transition-all inline-flex items-center justify-center" title="ลบแม่แบบนี้">
                                        <i class="ph-bold ph-trash text-sm"></i>
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Template Editor Form -->
                <form method="POST" class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200 p-4 sm:p-6 lg:p-8 space-y-6">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="template_key" value="<?= htmlspecialchars($currentTemplate['template_key']) ?>">
                    
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-100">
                        <div class="flex-1 min-w-0">
                            <h2 class="text-base sm:text-xl font-black text-slate-800 flex items-center gap-2">
                                <span class="w-8 h-8 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-lg shrink-0">
                                    <i class="ph-bold ph-list-numbers"></i>
                                </span>
                                <span><?= $isNewMode ? 'สร้างแม่แบบประเมินใหม่' : 'แก้ไขชุดคำถามในแม่แบบ' ?></span>
                            </h2>
                            <p class="text-xs text-slate-500 mt-1">สามารถปรับแต่งหมวดหมู่และข้อคำถาม หรือเลือกตั้งเป็นแม่แบบเริ่มต้นเมื่อสร้างกิจกรรมใหม่</p>
                        </div>
                        <button type="button" onclick="addQuestionRow()" class="px-4 py-2.5 bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white font-bold rounded-xl text-xs sm:text-sm transition-all flex items-center justify-center gap-1.5 shrink-0 active:scale-95 shadow-2xs">
                            <i class="ph-bold ph-plus text-base"></i> <span>เพิ่มคำถาม</span>
                        </button>
                    </div>

                    <!-- Template Name & Default Toggle -->
                    <div class="bg-slate-50/80 p-4 rounded-2xl border border-slate-200/80 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                        <div class="flex-1 min-w-0 w-full">
                            <label class="block text-xs font-bold text-slate-600 mb-1.5">ชื่อแม่แบบประเมิน (แสดงในตัวเลือกตอนสร้าง/แก้ไขกิจกรรม)</label>
                            <input type="text" name="template_name" value="<?= htmlspecialchars($currentTemplate['template_name']) ?>" class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all font-semibold text-slate-800" placeholder="เช่น แม่แบบที่ 2: อบรม/สัมมนา/บรรยายพิเศษ (11 ข้อ)" required>
                        </div>
                        <label class="inline-flex items-center gap-2.5 px-4 py-2.5 rounded-xl bg-white border border-slate-200 cursor-pointer hover:border-blue-400 transition-all shrink-0 select-none">
                            <input type="checkbox" name="set_as_default" value="1" <?= ((int)$currentTemplate['is_active'] === 1) ? 'checked' : '' ?> class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                            <span class="text-xs sm:text-sm font-bold text-slate-700">ใช้เป็นค่าเริ่มต้นเมื่อสร้างกิจกรรมใหม่</span>
                        </label>
                    </div>

                    <div id="questionsContainer" class="space-y-3.5">
                        <?php foreach ($defaults as $dq): ?>
                        <div class="q-row bg-slate-50/70 p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 hover:border-slate-300 transition-all flex flex-col sm:flex-row items-stretch sm:items-end gap-3">
                            <div class="w-full sm:w-72 shrink-0">
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">หมวดหมู่</label>
                                <input type="text" name="categories[]" value="<?= htmlspecialchars($dq['category']) ?>" class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all font-medium" placeholder="เช่น ด้านวิทยากร/ผู้บรรยาย" required>
                            </div>
                            <div class="flex-1 min-w-0 w-full">
                                <label class="block text-[11px] font-bold text-slate-500 mb-1">ข้อคำถาม</label>
                                <input type="text" name="questions[]" value="<?= htmlspecialchars($dq['question_text']) ?>" class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all font-medium" placeholder="ข้อความคำถามประเมิน..." required>
                            </div>
                            <div class="flex justify-end sm:justify-center shrink-0">
                                <button type="button" onclick="this.closest('.q-row').remove()" class="w-9 h-9 sm:w-10 sm:h-10 bg-red-50 text-red-500 hover:bg-red-600 hover:text-white rounded-xl flex items-center justify-center transition-all shrink-0 active:scale-95" title="ลบคำถามนี้">
                                    <i class="ph-bold ph-trash text-base"></i>
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex justify-end">
                        <button type="submit" class="w-full sm:w-auto px-7 py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-lg shadow-blue-500/20 hover:shadow-xl hover:shadow-blue-500/30 transition-all flex items-center justify-center gap-2 text-xs sm:text-sm active:scale-98">
                            <i class="ph-bold ph-floppy-disk text-lg"></i> <span>บันทึกแม่แบบประเมิน</span>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        function addQuestionRow() {
            const container = document.getElementById('questionsContainer');
            const rows = container.querySelectorAll('.q-row');
            let lastCat = '';
            if (rows.length > 0) {
                const lastCatInput = rows[rows.length - 1].querySelector('input[name="categories[]"]');
                if (lastCatInput) lastCat = lastCatInput.value;
            }
            const row = document.createElement('div');
            row.className = 'q-row bg-slate-50/70 p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 hover:border-slate-300 transition-all flex flex-col sm:flex-row items-stretch sm:items-end gap-3';
            row.innerHTML = `
                <div class="w-full sm:w-72 shrink-0">
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">หมวดหมู่</label>
                    <input type="text" name="categories[]" class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all font-medium" placeholder="หมวดหมู่คำถาม" required>
                </div>
                <div class="flex-1 min-w-0 w-full">
                    <label class="block text-[11px] font-bold text-slate-500 mb-1">ข้อคำถาม</label>
                    <input type="text" name="questions[]" class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all font-medium" placeholder="ข้อคำถาม" required>
                </div>
                <div class="flex justify-end sm:justify-center shrink-0">
                    <button type="button" onclick="this.closest('.q-row').remove()" class="w-9 h-9 sm:w-10 sm:h-10 bg-red-50 text-red-500 hover:bg-red-600 hover:text-white rounded-xl flex items-center justify-center transition-all shrink-0 active:scale-95" title="ลบคำถามนี้">
                        <i class="ph-bold ph-trash text-base"></i>
                    </button>
                </div>
            `;
            row.querySelector('input[name="categories[]"]').value = lastCat;
            container.appendChild(row);
        }
    </script>
</body>
</html>

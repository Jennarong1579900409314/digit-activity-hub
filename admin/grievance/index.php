<?php
/**
 * ============================================================================
 * DIGIT Admin: Student Voice & Academic Grievance Management
 * (ระบบบริหารจัดการเสียงนักศึกษาและเรื่องร้องทุกข์ทางวิชาการ)
 * Faculty of Digital Technology, Chiang Rai Rajabhat University
 * ============================================================================
 */
require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

// Granular RBAC Permission Guard for Grievance Module
// Sync fresh permissions from database to ensure real-time accuracy
$currentUser = $_SESSION['admin_user'] ?? $_SESSION['admin_username'] ?? '';
$currentUserId = (int)($_SESSION['admin_id'] ?? 0);
if (isset($pdo) && ($currentUserId > 0 || $currentUser !== '')) {
    try {
        if ($currentUserId > 0) {
            $uStmt = $pdo->prepare("SELECT id, username, role, permissions FROM users WHERE id = ? LIMIT 1");
            $uStmt->execute([$currentUserId]);
        } else {
            $uStmt = $pdo->prepare("SELECT id, username, role, permissions FROM users WHERE username = ? LIMIT 1");
            $uStmt->execute([$currentUser]);
        }
        $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
        if ($uRow) {
            $_SESSION['admin_user'] = $uRow['username'];
            $_SESSION['admin_username'] = $uRow['username'];
            $_SESSION['admin_role'] = !empty($uRow['role']) ? $uRow['role'] : ($uRow['username'] === 'D.crru' ? 'superadmin' : 'admin');
            if (!empty($uRow['permissions'])) {
                $dec = json_decode($uRow['permissions'], true);
                if (is_array($dec)) $_SESSION['admin_permissions'] = $dec;
            }
        }
    } catch (\Throwable $t) {}
}

$perms = $_SESSION['admin_permissions'] ?? [];
$isSuperAdmin = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') || (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === 'D.crru');
$hasGrievanceAccess = $isSuperAdmin || in_array('all', $perms) || in_array('grievance', $perms) || in_array('grievance_all', $perms) || in_array('grievance_academic', $perms) || in_array('grievance_coop', $perms) || in_array('grievance_it', $perms) || in_array('grievance_student_affairs', $perms);

if (!$hasGrievanceAccess) {
    $_SESSION['flash_error'] = "คุณไม่มีสิทธิ์เข้าถึงส่วนงานจัดการเรื่องร้องเรียนและรับฟังเสียงนักศึกษา";
    header("Location: ../dashboard.php");
    exit;
}

$page_title = 'จัดการเรื่องร้องทุกข์และเสียงนักศึกษา | Admin DIGIT';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <link rel="stylesheet" href="../../assets/css/style.css?v=2">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;800;900&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
        .font-outfit { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800 bg-slate-50">

    <!-- Admin Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content Panel -->
    <div class="flex-1 flex flex-col overflow-hidden relative">
        
        <!-- Mobile Header Bar -->
        <header class="md:hidden bg-slate-900 text-white p-4 flex justify-between items-center shadow-md z-30">
            <div class="flex items-center gap-2">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <span class="font-bold text-sm tracking-wide">จัดการเรื่องร้องทุกข์</span>
            </div>
            <a href="../../grievance.php" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold flex items-center gap-1 shadow-sm">
                <i class="ph-bold ph-arrow-square-out"></i>
                <span>หน้าเว็บจริง</span>
            </a>
        </header>

        <!-- Top Desktop Bar -->
        <div class="hidden md:flex items-center justify-between px-8 py-4 bg-white border-b border-slate-200/80 shadow-xs z-20">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-orange-100 text-[#f15927] flex items-center justify-center text-xl shadow-inner">
                    <i class="ph-fill ph-megaphone"></i>
                </div>
                <div>
                    <h1 class="text-lg font-black text-slate-900 leading-tight">ระบบรับฟังเสียงนักศึกษาและเรื่องร้องทุกข์ทางวิชาการ</h1>
                    <p class="text-xs text-slate-400 font-light">Student Voice & Academic Grievance Management System</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="button" onclick="loadGrievances(1)" class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5">
                    <i class="ph-bold ph-arrows-clockwise text-sm"></i>
                    <span>รีเฟรช</span>
                </button>
                <a href="../../grievance.php" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold transition-all shadow-md flex items-center gap-1.5">
                    <i class="ph-bold ph-arrow-square-out text-sm"></i>
                    <span>เปิดหน้ารับเรื่องนักศึกษา</span>
                </a>
            </div>
        </div>

        <!-- Scrollable Dashboard Body -->
        <main class="flex-1 overflow-y-auto p-4 sm:p-6 lg:p-8 space-y-6">

            <!-- Role Access Scope Banner (Dynamic RBAC) -->
            <div id="roleScopeBanner" class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4 transition-all">
                <div class="flex items-start sm:items-center gap-3.5">
                    <div id="roleScopeIconBox" class="w-11 h-11 rounded-2xl bg-slate-100 text-slate-600 flex items-center justify-center text-2xl shrink-0 shadow-inner">
                        <i class="ph-bold ph-shield-check"></i>
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-400">ขอบเขตสิทธิ์การเข้าถึง (Access Scope)</span>
                            <span id="roleScopeBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">กำลังตรวจสอบ...</span>
                        </div>
                        <p id="roleScopeDesc" class="text-xs text-slate-600 mt-0.5 font-light">กำลังเชื่อมโยงสิทธิ์สายงานตามบัญชีผู้ใช้งาน...</p>
                    </div>
                </div>
                <div id="roleScopeCategoriesTray" class="flex flex-wrap items-center gap-1.5 md:justify-end">
                    <!-- Dynamic Category Scope Badges -->
                </div>
            </div>

            <!-- KPI Stats Grid -->
            <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-4">
                
                <!-- Total -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold text-slate-400 uppercase tracking-wider">เรื่องทั้งหมด</div>
                        <div id="statTotal" class="text-2xl sm:text-3xl font-black text-slate-900 mt-1 font-outfit">0</div>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0">
                        <i class="ph-fill ph-files"></i>
                    </div>
                </div>

                <!-- Submitted (New) -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold text-amber-500 uppercase tracking-wider">รอตรวจสอบ</div>
                        <div id="statSubmitted" class="text-2xl sm:text-3xl font-black text-amber-600 mt-1 font-outfit">0</div>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                        <i class="ph-fill ph-bell-ringing"></i>
                    </div>
                </div>

                <!-- Investigating -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold text-indigo-500 uppercase tracking-wider">กำลังไต่สวน</div>
                        <div id="statInvestigating" class="text-2xl sm:text-3xl font-black text-indigo-600 mt-1 font-outfit">0</div>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl shrink-0">
                        <i class="ph-fill ph-hourglass-high"></i>
                    </div>
                </div>

                <!-- Resolved -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-between">
                    <div>
                        <div class="text-xs font-bold text-emerald-500 uppercase tracking-wider">ชี้แจง/ยุติแล้ว</div>
                        <div id="statResolved" class="text-2xl sm:text-3xl font-black text-emerald-600 mt-1 font-outfit">0</div>
                        <div id="statAckSub" class="text-[11px] text-slate-400 mt-0.5">รับทราบแล้ว 0</div>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                        <i class="ph-fill ph-check-circle"></i>
                    </div>
                </div>

                <!-- Rating -->
                <div class="p-4 sm:p-5 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex items-center justify-between col-span-2 sm:col-span-1">
                    <div>
                        <div class="text-xs font-bold text-orange-500 uppercase tracking-wider">ความพึงพอใจเฉลี่ย</div>
                        <div class="flex items-baseline gap-1 mt-1">
                            <span id="statAvgRating" class="text-2xl sm:text-3xl font-black text-orange-600 font-outfit">0.0</span>
                            <span class="text-xs text-slate-400">/ 5.0</span>
                        </div>
                    </div>
                    <div class="w-11 h-11 rounded-2xl bg-orange-50 text-[#f15927] flex items-center justify-center text-xl shrink-0">
                        <i class="ph-fill ph-star"></i>
                    </div>
                </div>

            </div>

            <!-- Filters & Search Toolbar -->
            <div class="p-4 rounded-2xl bg-white border border-slate-200/80 shadow-xs flex flex-col lg:flex-row items-center justify-between gap-3">
                
                <!-- Search Input -->
                <div class="relative w-full lg:w-80">
                    <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input type="text" id="filterSearch" oninput="debounceSearch()" placeholder="ค้นหา รหัส Ticket, หัวข้อ, รหัสนักศึกษา..."
                        class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-[#f15927] focus:outline-none">
                </div>

                <!-- Dropdown Filters -->
                <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                    
                    <!-- Category Filter -->
                    <select id="filterCategory" onchange="loadGrievances(1)" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 bg-white focus:ring-2 focus:ring-[#f15927] focus:outline-none">
                        <option value="">ทุกหมวดหมู่เรื่อง</option>
                        <option value="academic_grading">เรื่องเกรด / ข้อสอบ / การวัดผล</option>
                        <option value="curriculum_teaching">หลักสูตร / การสอน / อาจารย์</option>
                        <option value="internship_coop">ฝึกงาน / สหกิจศึกษา</option>
                        <option value="facilities_it">ห้องแล็บ / เครื่องคอมฯ / IT</option>
                        <option value="student_affairs">ทุน / กิจกรรม / วินัยนักศึกษา</option>
                        <option value="general_feedback">ข้อเสนอแนะทั่วไป</option>
                    </select>

                    <!-- Status Filter -->
                    <select id="filterStatus" onchange="loadGrievances(1)" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 bg-white focus:ring-2 focus:ring-[#f15927] focus:outline-none">
                        <option value="">ทุกสถานะ</option>
                        <option value="submitted">ยื่นเรื่องใหม่ (รอตรวจ)</option>
                        <option value="under_review">ส่งต่อตรวจสอบ</option>
                        <option value="investigating">กำลังไต่สวน</option>
                        <option value="resolved">ชี้แจง/แก้ไขแล้ว</option>
                        <option value="closed">ยุติเรื่อง</option>
                    </select>

                    <!-- Priority Filter -->
                    <select id="filterPriority" onchange="loadGrievances(1)" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 bg-white focus:ring-2 focus:ring-[#f15927] focus:outline-none">
                        <option value="">ทุกระดับความเร่งด่วน</option>
                        <option value="normal">ปกติ (Normal)</option>
                        <option value="urgent">เร่งด่วน (Urgent)</option>
                        <option value="critical">เร่งด่วนที่สุด (Critical)</option>
                    </select>

                    <!-- Acknowledgment & Dispute Filter -->
                    <select id="filterAcknowledged" onchange="loadGrievances(1)" class="px-3 py-2 rounded-xl border border-slate-200 text-xs font-medium text-slate-700 bg-white focus:ring-2 focus:ring-[#f15927] focus:outline-none">
                        <option value="">ทุกสถานะการรับทราบ / โต้แย้ง</option>
                        <option value="1">✓ รับทราบแล้ว</option>
                        <option value="0">⏳ รอยืนยันรับทราบ</option>
                        <option value="disputed">⚠️ นักศึกษายื่นข้อโต้แย้ง</option>
                    </select>

                </div>

            </div>

            <!-- Grievance Table / Cards -->
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                
                <!-- Table Header info -->
                <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#f15927] animate-pulse"></span>
                        <h3 class="font-bold text-sm sm:text-base text-slate-800">รายการเรื่องร้องเรียนและข้อเสนอแนะ</h3>
                    </div>
                    <span id="recordCountText" class="text-xs text-slate-400 font-mono">0 รายการ</span>
                </div>

                <!-- Desktop Table View -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-700 font-bold uppercase text-[11px] tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="p-4 w-36 whitespace-nowrap">รหัส Ticket</th>
                                <th class="p-4 min-w-[260px]">หัวข้อเรื่อง & บริบท</th>
                                <th class="p-4 w-36 whitespace-nowrap">หมวดหมู่</th>
                                <th class="p-4 w-40 whitespace-nowrap">ผู้ยื่นเรื่อง</th>
                                <th class="p-4 w-44 whitespace-nowrap">ผู้รับผิดชอบ</th>
                                <th class="p-4 w-48 min-w-[180px] text-center whitespace-nowrap">สถานะ</th>
                                <th class="p-4 w-28 text-center whitespace-nowrap">การจัดการ</th>
                            </tr>
                        </thead>
                        <tbody id="grievanceTableBody" class="divide-y divide-slate-100 font-medium">
                            <tr>
                                <td colspan="7" class="p-8 text-center text-slate-400">
                                    <i class="ph-bold ph-spinner animate-spin text-2xl mb-2 text-[#f15927]"></i>
                                    <div>กำลังโหลดข้อมูล...</div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div id="paginationContainer" class="p-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <div id="paginationInfo">หน้า 1 จาก 1</div>
                    <div class="flex items-center gap-1.5" id="paginationButtons"></div>
                </div>

            </div>

        </main>

    </div>

    <!-- Edit & Resolution Modal -->
    <div id="actionModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/80 backdrop-blur-sm hidden">
        <div class="bg-white rounded-3xl shadow-2xl border border-slate-200 max-w-2xl w-full max-h-[90vh] flex flex-col overflow-hidden animate-scale-up">
            
            <!-- Modal Header -->
            <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-orange-100 text-[#f15927] flex items-center justify-center text-lg">
                        <i class="ph-bold ph-note-pencil"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-sm sm:text-base text-slate-900">จัดการเรื่องและบันทึกข้อความชี้แจง</h3>
                        <p id="modalTicketSubtitle" class="text-xs text-slate-400 font-mono">Ticket: VOC-2569-XXXXX</p>
                    </div>
                </div>
                <button type="button" onclick="closeActionModal()" class="w-8 h-8 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-600 flex items-center justify-center transition-colors">
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>

            <!-- Modal Body Form -->
            <form id="actionForm" onsubmit="handleSaveAction(event)" class="p-6 space-y-5 overflow-y-auto flex-1">
                <input type="hidden" id="editGrievanceId" name="id">

                <!-- Case Info Card (Readonly) -->
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <span id="modalSubject" class="font-bold text-sm text-slate-800"></span>
                        <span id="modalCategoryBadge"></span>
                    </div>
                    <div id="modalDescription" class="text-slate-600 leading-relaxed font-light whitespace-pre-line"></div>
                    <div id="modalMetaContext" class="text-[11px] text-slate-400 pt-1 border-t border-slate-200 flex flex-wrap gap-x-4"></div>
                    <div id="modalEvidenceLink" class="pt-1"></div>
                </div>

                <!-- Student Acknowledgment & Rating Status Info -->
                <div id="modalAckRatingBox" class="hidden"></div>

                <!-- Access Warning Notice if Unauthorized to Respond -->
                <div id="modalPermissionWarning" class="hidden p-3.5 rounded-2xl bg-rose-50 border border-rose-200/80 text-rose-700 text-xs font-semibold flex items-center gap-2.5 shadow-xs">
                    <i class="ph-fill ph-warning-circle text-lg text-rose-600 shrink-0"></i>
                    <span id="modalPermissionWarningText">คุณไม่มีสิทธิ์ตอบหรือแก้ไขข้อร้องเรียนในหมวดหมู่นี้ (ระบบจำกัดสิทธิ์เฉพาะสายงานที่รับผิดชอบ)</span>
                </div>

                <!-- Form Controls Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    
                    <!-- Status -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider">สถานะการดำเนินงาน</label>
                            <span class="text-[11px] text-emerald-600 font-semibold flex items-center gap-1">
                                <i class="ph-bold ph-arrows-clockwise text-xs"></i> ลิงก์กับการรับทราบของ นศ.
                            </span>
                        </div>
                        <select name="status" id="editStatus" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold focus:ring-2 focus:ring-[#f15927] focus:outline-none">
                            <option value="submitted">ยื่นเรื่องใหม่ (Submitted)</option>
                            <option value="under_review">ส่งต่อตรวจสอบ (Under Review)</option>
                            <option value="investigating">กำลังไต่สวนข้อเท็จจริง (Investigating)</option>
                            <option value="resolved">ชี้แจง / แก้ไขปัญหาแล้ว (Resolved)</option>
                            <option value="closed">ยุติเรื่อง / ปิดเคส (Closed - นักศึกษารับทราบแล้ว)</option>
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1 font-light leading-relaxed">
                            💡 เมื่อตั้งสถานะเป็น <strong>"ชี้แจง / แก้ไขปัญหาแล้ว"</strong> และนักศึกษากดยืนยันรับทราบ ระบบจะเชื่อมโยงเปลี่ยนเป็น <strong>"ยุติเรื่อง / ปิดเคส"</strong> ให้อัตโนมัติ
                        </p>
                    </div>

                    <!-- Priority -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">ระดับความสำคัญ</label>
                        <select name="priority" id="editPriority" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold focus:ring-2 focus:ring-[#f15927] focus:outline-none">
                            <option value="normal">ปกติ (Normal)</option>
                            <option value="urgent">เร่งด่วน (Urgent)</option>
                            <option value="critical">เร่งด่วนที่สุด (Critical)</option>
                        </select>
                    </div>

                    <!-- Assigned Role -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">หน่วยงาน / ตำแหน่งที่รับผิดชอบตามสายงาน</label>
                        <select name="assigned_role" id="editAssignedRole" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-medium focus:ring-2 focus:ring-[#f15927] focus:outline-none">
                            <optgroup label="เจ้าหน้าที่ของแต่ละฝ่าย">
                                <option value="เจ้าหน้าที่ฝ่ายวิชาการ">1. เจ้าหน้าที่ฝ่ายวิชาการ</option>
                                <option value="เจ้าหน้าที่ฝ่ายกิจกรรมนักศึกษา">2. เจ้าหน้าที่ฝ่ายกิจกรรมนักศึกษา</option>
                                <option value="เจ้าหน้าที่ของแต่ละฝ่าย">เจ้าหน้าที่ของแต่ละฝ่าย (ทั่วไป)</option>
                            </optgroup>
                            <optgroup label="ผู้บริหารตามสายงาน / ประธานหลักสูตร / หัวหน้างาน">
                                <option value="ประธานหลักสูตร & รองคณบดีฝ่ายวิชาการ">ประธานหลักสูตร & รองคณบดีฝ่ายวิชาการ (เกรด, การวัดผล, การสอน)</option>
                                <option value="หัวหน้างานสหกิจศึกษา & อาจารย์นิเทศก์">หัวหน้างานสหกิจศึกษา & อาจารย์นิเทศก์ (ฝึกงาน, สหกิจศึกษา)</option>
                                <option value="ผู้ดูแลห้องปฏิบัติการคอมพิวเตอร์ & หัวหน้าสำนักงาน">ผู้ดูแลห้องปฏิบัติการคอมพิวเตอร์ & หัวหน้าสำนักงาน (แล็บ, อุปกรณ์, Wi-Fi)</option>
                                <option value="รองคณบดีฝ่ายพัฒนานักศึกษา">รองคณบดีฝ่ายพัฒนานักศึกษา (ทุน, วินัย, กิจกรรมนักศึกษา)</option>
                                <option value="คณะกรรมการประจำคณะ & คณบดี">คณะกรรมการประจำคณะ & คณบดี (อุทธรณ์ขั้นสูงสุด / นโยบาย)</option>
                            </optgroup>
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1 font-light leading-relaxed">
                            * <strong>นิยาม "เจ้าหน้าที่ของแต่ละฝ่าย":</strong> ประกอบด้วย <strong>1. เจ้าหน้าที่ฝ่ายวิชาการ</strong> และ <strong>2. เจ้าหน้าที่ฝ่ายกิจกรรมนักศึกษา</strong>
                        </p>
                    </div>

                    <!-- Assigned To Person Name -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">ชื่อผู้ได้รับมอบหมายให้ตรวจสอบ / ผู้ตอบชี้แจง (ถ้ามี)</label>
                        <input type="text" name="assigned_to" id="editAssignedTo" placeholder="เช่น เจ้าหน้าที่ฝ่ายกิจกรรมนักศึกษา, เจ้าหน้าที่ฝ่ายวิชาการ, ผศ.ดร.xxxx"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#f15927] focus:outline-none">
                    </div>

                    <!-- Resolution Note -->
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1.5">
                            ข้อความชี้แจง / ผลการพิจารณาอย่างเป็นทางการ <span class="text-slate-400 font-normal">(นักศึกษาจะเห็นข้อความนี้ในหน้าติดตามผล)</span>
                        </label>
                        <textarea name="resolution_note" id="editResolutionNote" rows="4" placeholder="ระบุข้อเท็จจริง ผลการตรวจสอบ มติของหลักสูตร หรือแนวทางการแก้ไขเยียวยา..."
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#f15927] focus:outline-none leading-relaxed"></textarea>
                    </div>

                </div>

                <!-- Modal Actions -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeActionModal()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-all">
                        ยกเลิก
                    </button>
                    <button type="submit" id="btnSaveAction" class="px-6 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold shadow-md transition-all flex items-center gap-1.5">
                        <i class="ph-bold ph-floppy-disk text-sm"></i>
                        <span>บันทึกข้อมูล</span>
                    </button>
                </div>

            </form>

        </div>
    </div>

<script>
if (typeof escapeHTML !== 'function') {
    function escapeHTML(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>'"`]/g, function (tag) {
            const charsToReplace = { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;', '`': '&#x60;' };
            return charsToReplace[tag] || tag;
        });
    }
}

const CATEGORY_DEFINITIONS = {
    'academic_grading': { label: 'เรื่องเกรด / ข้อสอบ / การวัดผล', shortLabel: 'เกรด/ข้อสอบ/วัดผล', color: 'bg-orange-100 text-[#f15927] border-orange-200' },
    'curriculum_teaching': { label: 'หลักสูตร / การสอน / อาจารย์', shortLabel: 'หลักสูตร/การสอน', color: 'bg-blue-100 text-blue-700 border-blue-200' },
    'internship_coop': { label: 'ฝึกงาน / สหกิจศึกษา', shortLabel: 'ฝึกงาน/สหกิจศึกษา', color: 'bg-emerald-100 text-emerald-700 border-emerald-200' },
    'facilities_it': { label: 'ห้องแล็บ / เครื่องคอมฯ / IT', shortLabel: 'ห้องแล็บ & IT', color: 'bg-purple-100 text-purple-700 border-purple-200' },
    'student_affairs': { label: 'ทุน / กิจกรรม / วินัยนักศึกษา', shortLabel: 'พัฒนานักศึกษา/ทุน', color: 'bg-rose-100 text-rose-700 border-rose-200' },
    'general_feedback': { label: 'ข้อเสนอแนะทั่วไป', shortLabel: 'ข้อเสนอแนะทั่วไป', color: 'bg-amber-100 text-amber-700 border-amber-200' }
};

let currentGrievanceData = [];
let currentPage = 1;
let searchTimer = null;
let userAccessScope = {
    isFullAccess: true,
    allowedCategories: null,
    username: '',
    role: ''
};
let isFilterCategoryPopulated = false;

function updateRoleScopeUI(allowedCats, userInfo) {
    const iconBox = document.getElementById('roleScopeIconBox');
    const badge = document.getElementById('roleScopeBadge');
    const desc = document.getElementById('roleScopeDesc');
    const tray = document.getElementById('roleScopeCategoriesTray');
    const filterCat = document.getElementById('filterCategory');

    userAccessScope.isFullAccess = (allowedCats === null);
    userAccessScope.allowedCategories = allowedCats;
    userAccessScope.username = userInfo?.username || '';
    userAccessScope.role = userInfo?.role || '';

    if (userAccessScope.isFullAccess) {
        if (iconBox) {
            iconBox.className = "w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl shrink-0 shadow-inner";
            iconBox.innerHTML = '<i class="ph-fill ph-shield-check"></i>';
        }
        if (badge) {
            badge.className = "px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200";
            badge.textContent = "ผู้ดูแลระบบสูงสุด (เข้าถึงได้ทุกหมวด All)";
        }
        if (desc) {
            desc.textContent = "คุณมีสิทธิ์เต็มในการตรวจสอบ มอบหมายงาน และตอบข้อร้องเรียนของทุกฝ่ายงานในคณะ";
        }
        if (tray) {
            tray.innerHTML = '<span class="text-xs text-emerald-700 font-semibold bg-emerald-50 px-3 py-1.5 rounded-xl border border-emerald-200 flex items-center gap-1.5"><i class="ph-bold ph-check-circle text-emerald-600"></i> ดูแลครบทั้ง 6 สายงาน</span>';
        }
    } else {
        const catCount = Array.isArray(allowedCats) ? allowedCats.length : 0;
        if (catCount === 0) {
            if (iconBox) {
                iconBox.className = "w-11 h-11 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl shrink-0 shadow-inner";
                iconBox.innerHTML = '<i class="ph-fill ph-warning-circle"></i>';
            }
            if (badge) {
                badge.className = "px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200";
                badge.textContent = "ไม่มีสิทธิ์เข้าถึงหมวดใดๆ";
            }
            if (desc) {
                desc.textContent = "บัญชีของคุณยังไม่ได้รับสิทธิ์เข้าถึงหมวดหมู่เรื่องร้องทุกข์ กรุณาแจ้ง Superadmin เปิดสิทธิ์ในหน้าจัดการผู้ใช้";
            }
            if (tray) {
                tray.innerHTML = '<span class="text-xs text-rose-600 font-semibold bg-rose-50 px-3 py-1.5 rounded-xl border border-rose-200">ยังไม่ได้รับสิทธิ์</span>';
            }
        } else {
            if (iconBox) {
                iconBox.className = "w-11 h-11 rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center text-2xl shrink-0 shadow-inner";
                iconBox.innerHTML = '<i class="ph-fill ph-user-circle-gear"></i>';
            }
            if (badge) {
                badge.className = "px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-100 text-orange-800 border border-orange-200";
                badge.textContent = `สิทธิ์เฉพาะสายงาน (${catCount} หมวดที่รับผิดชอบ)`;
            }
            if (desc) {
                desc.textContent = "ระบบแสดงและอนุญาตให้คุณตรวจสอบและตอบเฉพาะเรื่องที่อยู่ในสายงานความรับผิดชอบของคุณเท่านั้น";
            }
            
            let chips = '';
            allowedCats.forEach(catKey => {
                const def = CATEGORY_DEFINITIONS[catKey] || { shortLabel: catKey, color: 'bg-slate-100 text-slate-700 border-slate-200' };
                chips += `<span class="px-2.5 py-1 rounded-xl text-xs font-bold border ${def.color} shadow-2xs">${def.shortLabel}</span>`;
            });
            if (tray) tray.innerHTML = chips;
        }

        // Adjust Filter Dropdown options once
        if (!isFilterCategoryPopulated && filterCat) {
            const currentSelected = filterCat.value;
            filterCat.innerHTML = `<option value="">ทุกหมวดในสายงานของคุณ (${catCount} หมวด)</option>`;
            if (Array.isArray(allowedCats)) {
                allowedCats.forEach(catKey => {
                    const def = CATEGORY_DEFINITIONS[catKey];
                    if (def) {
                        const opt = document.createElement('option');
                        opt.value = catKey;
                        opt.textContent = def.label;
                        if (currentSelected === catKey) opt.selected = true;
                        filterCat.appendChild(opt);
                    }
                });
            }
            isFilterCategoryPopulated = true;
        }
    }
}

function debounceSearch() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        loadGrievances(1);
    }, 350);
}

// Load Grievances via API
async function loadGrievances(page = 1) {
    currentPage = page;
    const tbody = document.getElementById('grievanceTableBody');
    const search = document.getElementById('filterSearch').value.trim();
    const category = document.getElementById('filterCategory').value;
    const status = document.getElementById('filterStatus').value;
    const priority = document.getElementById('filterPriority').value;
    const isAck = document.getElementById('filterAcknowledged')?.value || '';

    tbody.innerHTML = `
        <tr>
            <td colspan="7" class="p-8 text-center text-slate-400">
                <i class="ph-bold ph-spinner animate-spin text-2xl mb-2 text-[#f15927]"></i>
                <div>กำลังโหลดข้อมูล...</div>
            </td>
        </tr>
    `;

    try {
        const queryParams = {
            action: 'adminGetGrievances',
            page: page,
            limit: 20,
            search: search,
            category: category,
            status: status,
            priority: priority
        };
        if (isAck !== '') {
            queryParams.is_acknowledged = isAck;
        }
        const query = new URLSearchParams(queryParams);

        const res = await fetch(`../../api/index.php?${query.toString()}`);
        const result = await res.json();

        if (result.success) {
            currentGrievanceData = result.data || [];
            updateRoleScopeUI(result.allowed_categories, result.user);
            renderStats(result.stats || {});
            renderTable(currentGrievanceData);
            renderPagination(result.pagination || {});
        } else {
            tbody.innerHTML = `
                <tr><td colspan="7" class="p-6 text-center text-rose-500">${result.message || 'ไม่สามารถโหลดข้อมูลได้'}</td></tr>
            `;
        }
    } catch (err) {
        tbody.innerHTML = `
            <tr><td colspan="7" class="p-6 text-center text-rose-500">เกิดข้อผิดพลาดในการโหลดข้อมูล: ${err.message}</td></tr>
        `;
    }
}

function renderStats(stats) {
    document.getElementById('statTotal').textContent = stats.total || 0;
    document.getElementById('statSubmitted').textContent = stats.submitted || 0;
    document.getElementById('statInvestigating').textContent = stats.investigating || 0;
    document.getElementById('statResolved').textContent = stats.resolved || 0;
    const statAckEl = document.getElementById('statAckSub');
    if (statAckEl) statAckEl.textContent = 'รับทราบแล้ว ' + (stats.acknowledged || 0);
    document.getElementById('statAvgRating').textContent = (stats.avg_rating || 0).toFixed(1);
}

function getPriorityBadge(priority) {
    switch (priority) {
        case 'critical':
            return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-300 whitespace-nowrap"><i class="ph-fill ph-fire text-rose-600"></i> ด่วนที่สุด</span>';
        case 'urgent':
            return '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-300 whitespace-nowrap"><i class="ph-fill ph-warning-circle text-amber-600"></i> เร่งด่วน</span>';
        default:
            return '<span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-medium bg-slate-100 text-slate-600 border border-slate-200 whitespace-nowrap">ปกติ</span>';
    }
}

function getStatusBadge(status) {
    switch (status) {
        case 'submitted':
            return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200 whitespace-nowrap"><span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span> ยื่นเรื่องใหม่</span>';
        case 'under_review':
            return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 whitespace-nowrap"><span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span> ส่งต่อตรวจสอบ</span>';
        case 'investigating':
            return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200 whitespace-nowrap"><span class="w-1.5 h-1.5 rounded-full bg-purple-500 animate-pulse"></span> กำลังไต่สวน</span>';
        case 'resolved':
            return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-300 whitespace-nowrap"><i class="ph-bold ph-check text-xs text-emerald-600"></i> ชี้แจง/แก้ไขแล้ว</span>';
        case 'closed':
            return '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700 border border-slate-300 whitespace-nowrap"><i class="ph-bold ph-archive text-xs text-slate-500"></i> ยุติเรื่อง / ปิดเคส</span>';
        default:
            return `<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-700 border border-slate-200 whitespace-nowrap">${status}</span>`;
    }
}

function getCategoryPill(cat) {
    const map = {
        'academic_grading': { label: 'เรื่องเกรด/วัดผล', color: 'bg-orange-50 text-[#f15927] border-orange-200' },
        'curriculum_teaching': { label: 'หลักสูตร/การสอน', color: 'bg-blue-50 text-blue-700 border-blue-200' },
        'internship_coop': { label: 'ฝึกงาน/สหกิจฯ', color: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
        'facilities_it': { label: 'ห้องแล็บ/IT', color: 'bg-purple-50 text-purple-700 border-purple-200' },
        'student_affairs': { label: 'กิจการนักศึกษา', color: 'bg-rose-50 text-rose-700 border-rose-200' },
        'general_feedback': { label: 'ข้อเสนอแนะ', color: 'bg-amber-50 text-amber-700 border-amber-200' }
    };
    const c = map[cat] || { label: cat, color: 'bg-slate-50 text-slate-700 border-slate-200' };
    return `<span class="inline-block px-2.5 py-1 rounded-lg text-xs font-bold border ${c.color} whitespace-nowrap shadow-2xs">${c.label}</span>`;
}

function renderTable(items) {
    const tbody = document.getElementById('grievanceTableBody');
    document.getElementById('recordCountText').textContent = `${items.length} รายการ`;

    if (!items || items.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="p-8 text-center text-slate-400">
                    <i class="ph-bold ph-tray text-3xl mb-2 text-slate-300"></i>
                    <div>ไม่พบรายการเรื่องร้องเรียนตามเงื่อนไขที่เลือก</div>
                </td>
            </tr>
        `;
        return;
    }

    let rows = '';
    items.forEach(row => {
        const isAnon = row.is_anonymous == '1';
        const studentInfo = isAnon 
            ? `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap"><i class="ph-bold ph-incognito text-amber-600 text-sm"></i> ไม่เปิดเผยตัวตน</span>`
            : `<div>
                <div class="font-bold text-slate-800 text-xs">${escapeHTML(row.student_name || 'ไม่ระบุชื่อ')}</div>
                <div class="text-[11px] text-slate-400 font-mono mt-0.5">${escapeHTML(row.student_id || '-')}</div>
               </div>`;

        let contextSub = '';
        if (row.related_course) contextSub += `<span class="text-[11px] text-slate-600 mr-1.5 bg-slate-100 px-2 py-0.5 rounded border border-slate-200/60"><strong>วิชา:</strong> ${escapeHTML(row.related_course)}</span>`;
        if (row.related_instructor) contextSub += `<span class="text-[11px] text-slate-600 mr-1.5 bg-slate-100 px-2 py-0.5 rounded border border-slate-200/60"><strong>ผู้สอน:</strong> ${escapeHTML(row.related_instructor)}</span>`;
        if (row.related_company) contextSub += `<span class="text-[11px] text-slate-600 bg-slate-100 px-2 py-0.5 rounded border border-slate-200/60"><strong>สถานที่:</strong> ${escapeHTML(row.related_company)}</span>`;

        rows += `
            <tr class="hover:bg-slate-50/80 transition-colors">
                <td class="p-4 align-top">
                    <span class="font-mono text-xs font-black text-slate-900 block">${row.ticket_code}</span>
                    <span class="text-[11px] text-slate-400 font-mono mt-0.5 block">${row.created_at ? row.created_at.substring(0, 16) : ''}</span>
                    <div class="mt-1.5">${getPriorityBadge(row.priority)}</div>
                </td>
                <td class="p-4 align-top">
                    <div class="font-bold text-slate-900 text-xs sm:text-sm leading-snug line-clamp-2">${escapeHTML(row.subject)}</div>
                    <div class="text-xs text-slate-500 line-clamp-2 mt-1 font-light leading-relaxed">${escapeHTML(row.description)}</div>
                    ${contextSub ? `<div class="mt-2 flex flex-wrap gap-1">${contextSub}</div>` : ''}
                </td>
                <td class="p-4 align-top">
                    ${getCategoryPill(row.category)}
                </td>
                <td class="p-4 align-top">
                    ${studentInfo}
                </td>
                <td class="p-4 align-top text-xs">
                    <div class="text-slate-800 font-bold leading-tight">${escapeHTML(row.assigned_role || 'รอมอบหมาย')}</div>
                    ${row.assigned_to ? `<div class="inline-flex items-center gap-1 text-[11px] text-slate-600 mt-1.5 bg-slate-100 px-2 py-0.5 rounded border border-slate-200/60 whitespace-nowrap"><i class="ph-bold ph-user text-slate-400"></i> ผู้รับ: ${escapeHTML(row.assigned_to)}</div>` : ''}
                </td>
                <td class="p-4 align-top text-center">
                    <div class="flex flex-col items-center justify-center gap-1.5 min-w-[160px]">
                        ${getStatusBadge(row.status)}
                        ${row.dispute_count > 0 && row.status === 'investigating' ? `
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-800 bg-rose-50 border border-rose-300 px-2.5 py-0.5 rounded-full whitespace-nowrap shadow-2xs" title="นักศึกษายื่นข้อโต้แย้งคำชี้แจง">
                                <i class="ph-bold ph-warning-circle text-rose-600"></i> นศ. ยื่นข้อโต้แย้ง
                            </span>
                        ` : ''}
                        ${row.resolved_by ? `<span class="text-[11px] text-emerald-700 font-medium whitespace-nowrap">ผู้ชี้แจง: <strong>${escapeHTML(row.resolved_by)}</strong></span>` : ''}
                        ${row.resolution_note ? (
                            row.is_acknowledged == '1'
                                ? `<span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-800 bg-emerald-50 border border-emerald-300 px-2.5 py-0.5 rounded-full whitespace-nowrap shadow-2xs" title="รับทราบเมื่อ ${escapeHTML(row.acknowledged_at || '')} น."><i class="ph-fill ph-check-circle text-emerald-600"></i> รับทราบแล้ว</span>`
                                : (row.dispute_count > 0 && row.status === 'investigating'
                                    ? ''
                                    : `<span class="inline-flex items-center gap-1 text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-300 px-2.5 py-0.5 rounded-full whitespace-nowrap shadow-2xs" title="รอนักศึกษากดยืนยันรับทราบข้อมูลในระบบ"><i class="ph-bold ph-clock-countdown text-amber-600"></i> รอนักศึกษารับทราบ</span>`
                                )
                        ) : ''}
                        ${row.student_rating ? `<span class="inline-flex items-center gap-1 text-[11px] font-bold text-amber-600 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded whitespace-nowrap">★ ${row.student_rating}/5</span>` : ''}
                    </div>
                </td>
                <td class="p-4 align-top text-center">
                    <div class="flex items-center justify-center gap-1.5">
                        <button type="button" onclick="openActionModal(${row.id})" class="p-2 rounded-xl bg-orange-50 hover:bg-orange-100 text-[#f15927] border border-orange-200/80 transition-all shadow-2xs" title="จัดการเคส / ชี้แจง">
                            <i class="ph-bold ph-pencil-simple text-base"></i>
                        </button>
                        <button type="button" onclick="deleteGrievance(${row.id}, '${row.ticket_code}')" class="p-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200/80 transition-all shadow-2xs" title="ลบเรื่อง">
                            <i class="ph-bold ph-trash text-base"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
    tbody.innerHTML = rows;
}

function renderPagination(pg) {
    const info = document.getElementById('paginationInfo');
    const btnBox = document.getElementById('paginationButtons');
    info.textContent = `หน้า ${pg.page || 1} จาก ${pg.total_pages || 1} (รวม ${pg.total || 0} รายการ)`;

    let btns = '';
    const totalP = pg.total_pages || 1;
    const cur = pg.page || 1;

    if (cur > 1) {
        btns += `<button type="button" onclick="loadGrievances(${cur - 1})" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs">ก่อนหน้า</button>`;
    }
    if (cur < totalP) {
        btns += `<button type="button" onclick="loadGrievances(${cur + 1})" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 text-xs">ถัดไป</button>`;
    }
    btnBox.innerHTML = btns;
}

// Modal Handling
function openActionModal(id) {
    const item = currentGrievanceData.find(x => x.id == id);
    if (!item) return;

    // Check permission for this specific grievance category
    const isFull = userAccessScope.isFullAccess;
    const isAllowed = isFull || (Array.isArray(userAccessScope.allowedCategories) && userAccessScope.allowedCategories.includes(item.category));
    const btnSave = document.getElementById('btnSaveAction');
    const warningBox = document.getElementById('modalPermissionWarning');
    const warningText = document.getElementById('modalPermissionWarningText');

    if (!isAllowed) {
        if (warningBox) warningBox.classList.remove('hidden');
        if (warningText) warningText.textContent = "คุณไม่มีสิทธิ์ตอบหรือแก้ไขข้อร้องเรียนในหมวดนี้ (สายงานของคุณไม่ตรงกับหมวดหมู่นี้)";
        if (btnSave) {
            btnSave.disabled = true;
            btnSave.classList.add('opacity-50', 'cursor-not-allowed');
        }
    } else {
        if (warningBox) warningBox.classList.add('hidden');
        if (btnSave) {
            btnSave.disabled = false;
            btnSave.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    }

    document.getElementById('editGrievanceId').value = item.id;
    document.getElementById('modalTicketSubtitle').textContent = `Ticket: ${item.ticket_code} (ยื่นเมื่อ: ${item.created_at})`;
    document.getElementById('modalSubject').textContent = item.subject;
    document.getElementById('modalDescription').textContent = item.description;
    document.getElementById('modalCategoryBadge').innerHTML = getCategoryPill(item.category);

    let ctx = '';
    if (item.is_anonymous == '1') {
        ctx += `<span class="text-amber-600 font-bold"><i class="ph-bold ph-incognito"></i> ยื่นแบบไม่เปิดเผยตัวตน</span>`;
    } else {
        ctx += `<span>ผู้ยื่น: ${escapeHTML(item.student_name || '')} (${escapeHTML(item.student_id || '')})</span>`;
        if (item.student_email) ctx += `<span>อีเมล: ${escapeHTML(item.student_email)}</span>`;
        if (item.student_phone) ctx += `<span>เบอร์: ${escapeHTML(item.student_phone)}</span>`;
    }
    if (item.related_course) ctx += `<span>วิชา: ${escapeHTML(item.related_course)}</span>`;
    if (item.related_instructor) ctx += `<span>ผู้สอน: ${escapeHTML(item.related_instructor)}</span>`;
    if (item.related_company) ctx += `<span>สถานที่: ${escapeHTML(item.related_company)}</span>`;
    document.getElementById('modalMetaContext').innerHTML = ctx;

    const fileBox = document.getElementById('modalEvidenceLink');
    if (item.evidence_file) {
        fileBox.innerHTML = `
            <a href="../../${escapeHTML(item.evidence_file)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs text-[#f15927] hover:underline font-bold">
                <i class="ph-bold ph-paperclip"></i> ดูไฟล์หลักฐานแนบ (${escapeHTML(item.evidence_file.split('/').pop())})
            </a>
        `;
    } else {
        fileBox.innerHTML = '<span class="text-[11px] text-slate-400">ไม่มีไฟล์แนบ</span>';
    }

    // Default assigned role intelligently according to category if blank
    let defaultRole = item.assigned_role;
    if (!defaultRole) {
        if (item.category === 'academic_grading' || item.category === 'curriculum_teaching') {
            defaultRole = (item.priority === 'normal') 
                ? 'เจ้าหน้าที่ฝ่ายวิชาการ' 
                : 'ประธานหลักสูตร & รองคณบดีฝ่ายวิชาการ';
        } else if (item.category === 'internship_coop') {
            defaultRole = 'หัวหน้างานสหกิจศึกษา & อาจารย์นิเทศก์';
        } else if (item.category === 'facilities_it') {
            defaultRole = 'ผู้ดูแลห้องปฏิบัติการคอมพิวเตอร์ & หัวหน้าสำนักงาน';
        } else if (item.category === 'student_affairs') {
            defaultRole = (item.priority === 'normal') 
                ? 'เจ้าหน้าที่ฝ่ายกิจกรรมนักศึกษา' 
                : 'รองคณบดีฝ่ายพัฒนานักศึกษา';
        } else {
            defaultRole = 'คณะกรรมการประจำคณะ & คณบดี';
        }
    }

    // Default assigned to person if blank
    let defaultAssignedTo = item.assigned_to;
    if (!defaultAssignedTo && userAccessScope.username && !userAccessScope.isFullAccess) {
        defaultAssignedTo = userAccessScope.username;
    }

    document.getElementById('editStatus').value = item.status;
    document.getElementById('editPriority').value = item.priority;
    
    const roleSelect = document.getElementById('editAssignedRole');
    if (roleSelect) {
        if (defaultRole) {
            let hasOption = Array.from(roleSelect.options).some(opt => opt.value === defaultRole);
            if (!hasOption) {
                const newOpt = document.createElement('option');
                newOpt.value = defaultRole;
                newOpt.textContent = defaultRole;
                roleSelect.appendChild(newOpt);
            }
            roleSelect.value = defaultRole;
        } else {
            roleSelect.selectedIndex = 0;
        }
    }

    document.getElementById('editAssignedTo').value = defaultAssignedTo || '';
    document.getElementById('editResolutionNote').value = item.resolution_note || '';

    // Student Acknowledgment & Rating Display
    const ackBox = document.getElementById('modalAckRatingBox');
    if (ackBox) {
        if (item.dispute_count > 0 && item.status === 'investigating') {
            ackBox.classList.remove('hidden');
            ackBox.className = 'p-4 rounded-2xl bg-rose-50 border border-rose-300 text-rose-900 text-xs space-y-2.5 shadow-2xs';
            ackBox.innerHTML = `
                <div class="flex items-center justify-between">
                    <span class="font-bold flex items-center gap-1.5 text-rose-700 text-sm">
                        <i class="ph-bold ph-warning-circle text-lg"></i> นักศึกษายื่นข้อโต้แย้งคำชี้แจง (รอบที่ ${item.dispute_count})
                    </span>
                    <span class="text-[11px] text-rose-600 font-mono">${escapeHTML(item.disputed_at || '-')} น.</span>
                </div>
                <div class="p-3 bg-white rounded-xl border border-rose-200 text-slate-800 font-light whitespace-pre-line leading-relaxed text-xs">
                    <strong class="font-bold text-slate-900 block mb-1">ข้อความโต้แย้งจากนักศึกษา:</strong>
                    ${escapeHTML(item.dispute_reason || '')}
                </div>
                ${item.dispute_attachment ? `
                    <div class="text-[11px] pt-1">
                        <a href="../../uploads/grievance/${encodeURIComponent(item.dispute_attachment)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-blue-600 hover:underline font-semibold bg-blue-50 px-2.5 py-1 rounded-lg border border-blue-200">
                            <i class="ph-bold ph-paperclip"></i> ดูเอกสารหลักฐานที่นักศึกษาแนบมา
                        </a>
                    </div>
                ` : ''}
                <div class="text-[11px] text-rose-700 bg-rose-100/60 p-2 rounded-xl flex items-center gap-1">
                    <i class="ph-bold ph-info"></i> โปรดตรวจสอบข้อเท็จจริงเพิ่มเติม และปรับปรุงข้อความชี้แจงอย่างเป็นทางการด้านล่างเพื่อตอบกลับนักศึกษา
                </div>
            `;
        } else if (item.resolution_note) {
            ackBox.classList.remove('hidden');
            if (item.is_acknowledged == '1') {
                ackBox.className = 'p-3.5 rounded-2xl bg-emerald-50 border border-emerald-300 text-emerald-800 text-xs flex items-center justify-between flex-wrap gap-2 shadow-2xs';
                ackBox.innerHTML = `
                    <div class="flex items-center gap-2">
                        <i class="ph-fill ph-check-circle text-2xl text-emerald-600"></i>
                        <div>
                            <div class="font-bold text-emerald-900 flex items-center gap-1.5">
                                <span>นักศึกษายืนยันรับทราบคำชี้แจงแล้ว</span>
                                <span class="px-2 py-0.5 rounded-md bg-emerald-200/70 text-emerald-800 text-[10px] font-bold">ปิดเคสอัตโนมัติ</span>
                            </div>
                            <div class="text-[11px] text-emerald-700 font-mono mt-0.5">รับทราบเมื่อ: ${escapeHTML(item.acknowledged_at || '-')} น.</div>
                        </div>
                    </div>
                    ${item.student_rating ? `
                        <div class="px-2.5 py-1 rounded-xl bg-white border border-emerald-200 text-amber-500 font-bold flex items-center gap-1 shadow-2xs">
                            <span>★</span> <span>${item.student_rating}/5 ดาว</span>
                            ${item.student_rating_comment ? `<span class="text-slate-500 font-normal text-[11px] ml-1 font-light">("${escapeHTML(item.student_rating_comment)}")</span>` : ''}
                        </div>
                    ` : '<span class="text-[11px] text-emerald-700 font-medium">(ยังไม่ได้ส่งคะแนนดาว)</span>'}
                `;
            } else {
                ackBox.className = 'p-3.5 rounded-2xl bg-amber-50 border border-amber-300 text-amber-800 text-xs flex items-center justify-between flex-wrap gap-2 shadow-2xs';
                ackBox.innerHTML = `
                    <div class="flex items-center gap-2">
                        <i class="ph-bold ph-hourglass-medium text-2xl text-amber-600"></i>
                        <div>
                            <div class="font-bold text-amber-900">สถานะ: ชี้แจงแล้ว (รอนักศึกษากดยืนยันรับทราบ หรือยื่นข้อโต้แย้ง)</div>
                            <div class="text-[11px] text-amber-700 mt-0.5">นักศึกษาสามารถกดยืนยันรับทราบ (ระบบปิดเคสอัตโนมัติ) หรือยื่นข้อโต้แย้งเพิ่มเติมได้ (สูงสุด 1 ครั้ง)</div>
                        </div>
                    </div>
                `;
            }
        } else {
            ackBox.classList.add('hidden');
            ackBox.innerHTML = '';
        }
    }

    document.getElementById('actionModal').classList.remove('hidden');
}

function closeActionModal() {
    document.getElementById('actionModal').classList.add('hidden');
}

// Save Action / Update Grievance
async function handleSaveAction(e) {
    e.preventDefault();
    const btn = document.getElementById('btnSaveAction');
    const form = document.getElementById('actionForm');
    const formData = new FormData(form);

    const payload = {};
    formData.forEach((val, key) => payload[key] = val);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    payload.csrf_token = csrfToken;

    btn.disabled = true;
    btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i> บันทึก...';

    try {
        const res = await fetch('../../api/index.php?action=adminUpdateGrievance', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
            body: JSON.stringify(payload)
        });
        const result = await res.json();

        if (result.success) {
            Swal.fire({
                icon: 'success',
                title: 'บันทึกสำเร็จ',
                text: result.message,
                timer: 1500,
                showConfirmButton: false
            });
            closeActionModal();
            loadGrievances(currentPage);
        } else {
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: result.message
            });
        }
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'เชื่อมต่อล้มเหลว',
            text: err.message
        });
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<i class="ph-bold ph-floppy-disk text-sm"></i> <span>บันทึกข้อมูล</span>';
    }
}

// Delete Grievance Action
async function deleteGrievance(id, ticketCode) {
    const confirm = await Swal.fire({
        title: 'ยืนยันการลบเรื่องร้องเรียน?',
        html: `คุณกำลังจะลบ Ticket: <strong class="text-[#f15927] font-mono">${ticketCode}</strong><br><small class="text-slate-400">การดำเนินการนี้ไม่สามารถย้อนกลับได้</small>`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e11d48',
        cancelButtonColor: '#94a3b8',
        confirmButtonText: 'ลบทันที',
        cancelButtonText: 'ยกเลิก'
    });

    if (confirm.isConfirmed) {
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const res = await fetch('../../api/index.php?action=adminDeleteGrievance', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ id: id, csrf_token: csrfToken })
            });
            const result = await res.json();

            if (result.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'ลบข้อมูลสำเร็จ',
                    timer: 1500,
                    showConfirmButton: false
                });
                loadGrievances(currentPage);
            } else {
                Swal.fire({ icon: 'error', title: 'ไม่สามารถลบได้', text: result.message });
            }
        } catch (err) {
            Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: err.message });
        }
    }
}

// Initial Load
document.addEventListener('DOMContentLoaded', () => {
    loadGrievances(1);
});
</script>

</body>
</html>

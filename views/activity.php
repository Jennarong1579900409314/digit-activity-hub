<?php
$activityIsAdminSession = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
$activitySessionStudent = null;
$activitySessionSid = trim((string)($_SESSION['portfolio_student_id'] ?? $_SESSION['student_id'] ?? ''));
if ($activitySessionSid !== '' && isset($pdo) && is_object($pdo)) {
    try {
        $stmtActSess = $pdo->prepare("SELECT student_id, first_name, last_name, major, avatar_index FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
        $stmtActSess->execute([$activitySessionSid]);
        $actSessRow = $stmtActSess->fetch(PDO::FETCH_ASSOC);
        if ($actSessRow) {
            $activitySessionStudent = [
                'id' => (string)$actSessRow['student_id'],
                'name' => trim(((string)($actSessRow['first_name'] ?? '')) . ' ' . ((string)($actSessRow['last_name'] ?? ''))) ?: 'ไม่มีชื่อ',
                'major' => !empty($actSessRow['major']) ? (string)$actSessRow['major'] : 'ไม่ระบุสาขา',
                'avatar_index' => (int)($actSessRow['avatar_index'] ?? 0),
                'is_authenticated' => true
            ];
        }
    } catch (Throwable $e) {
        $activitySessionStudent = null;
    }
}
?>
<div
    class="lp-canvas flex-1 w-full max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-12 pt-6 sm:pt-8 md:pt-10 pb-28 md:pb-14 fade-in">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8 pb-6 border-b border-slate-200 dark:border-slate-800 relative">
        <div>
            <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800/80 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold tracking-wider uppercase mb-2.5">
                <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                <span>Activity Transcript</span>
            </div>
            <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold lp-text-title tracking-tight">ประวัติเข้าร่วมกิจกรรม</h1>
            <p class="text-xs sm:text-sm md:text-base lp-text-muted mt-1.5">
                ตรวจสอบประวัติการเข้าร่วมกิจกรรมและเกณฑ์คุณสมบัติคณะเทคโนโลยีดิจิทัล
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2.5 w-fit shrink-0">
            <button type="button" id="export-pdf-btn" onclick="exportTranscriptPDF()"
                class="lp-btn-primary px-4 py-2 rounded-xl text-xs sm:text-sm inline-flex items-center gap-2 w-fit shrink-0 cursor-pointer"
                title="พิมพ์หนังสือรับรองการเข้าร่วมกิจกรรม (Transcript PDF)">
                <i class="ph-bold ph-file-pdf text-base"></i>
                <span>Transcript</span>
            </button>
            <a href="<?= app_url('') ?>" class="lp-btn-secondary px-4 py-2 rounded-xl text-xs sm:text-sm inline-flex items-center gap-2 w-fit shrink-0">
                <i class="ph-bold ph-arrow-left"></i>
                <span>กลับหน้าหลัก</span>
            </a>
        </div>
    </div>

    <!-- Hidden Template for PDF Export -->
    <div id="transcript-template" style="display:none;">
        <div id="pdf-content" class="bg-white"
            style="padding: 10px; color: #1e293b; font-family: 'Prompt', sans-serif; box-sizing: border-box; position: relative; display: flex; flex-direction: column;">

            <div style="position: relative; z-index: 10; flex-grow: 1; display: flex; flex-direction: column;">
                <div id="pdf-header-container">
                    <div style="text-align: center; padding-bottom: 15px; margin-bottom: 20px;">
                        <div
                            style="width: 70px; height: 70px; background: linear-gradient(135deg, #c2410c, #f97316); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px auto; box-shadow: 0 4px 10px rgba(234, 88, 12, 0.3);">
                            <i class="ph-fill ph-student" style="font-size: 35px;"></i>
                        </div>
                        <h1
                            style="font-size: 26px; font-weight: 300; margin: 0; color: #431407; letter-spacing: 0.5px; line-height: 1.5;">
                            คณะเทคโนโลยีดิจิทัล</h1>
                        <h2
                            style="font-size: 16px; font-weight: 300; color: #64748b; margin: 2px 0 0 0; line-height: 1.5;">
                            มหาวิทยาลัยราชภัฏเชียงราย</h2>

                        <div
                            style="margin: 20px auto; width: 100px; height: 3px; background: #f97316; border-radius: 2px;">
                        </div>
                        <h3
                            style="font-size: 22px; font-weight: 300; color: #9a3412; margin: 0; line-height: 1.5; padding-top: 5px;">
                            ใบรับรองและประวัติการเข้าร่วมกิจกรรม</h3>
                    </div>

                    <div
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; background: #f8fafc; padding: 15px 25px; border-radius: 12px; border-left: 5px solid #f97316;">
                        <div style="flex: 1;">
                            <p
                                style="margin: 0; font-size: 12px; color: #64748b; font-weight: 300; text-transform: uppercase; line-height: 1.5;">
                                ชื่อ-สกุล</p>
                            <p style="margin: 2px 0 0 0; font-size: 18px; font-weight: 300; color: #0f172a; white-space: nowrap; line-height: 1.5; padding-top: 2px;"
                                id="pdf-student-name">-</p>
                        </div>
                        <div style="flex: 1; text-align: center;">
                            <p
                                style="margin: 0; font-size: 12px; color: #64748b; font-weight: 300; text-transform: uppercase; line-height: 1.5;">
                                สาขา</p>
                            <p style="margin: 2px 0 0 0; font-size: 18px; font-weight: 300; color: #0f172a; white-space: nowrap; line-height: 1.5; padding-top: 2px;"
                                id="pdf-student-major">-</p>
                        </div>
                        <div style="flex: 1; text-align: right;">
                            <p
                                style="margin: 0; font-size: 12px; color: #64748b; font-weight: 300; text-transform: uppercase; line-height: 1.5;">
                                รหัสนักศึกษา</p>
                            <p style="margin: 2px 0 0 0; font-size: 18px; font-weight: 300; color: #0f172a; white-space: nowrap; line-height: 1.5; padding-top: 2px;"
                                id="pdf-student-id">-</p>
                        </div>
                    </div>

                    <div style="display: flex; gap: 15px; margin-bottom: 25px;">
                        <div
                            style="flex: 1; background: linear-gradient(to right, #fff7ed, #ffffff); padding: 15px; border-radius: 12px; border: 1px solid #fed7aa; display: flex; align-items: center; gap: 15px;">
                            <div
                                style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 10px; color: #ea580c;">
                                <i class="ph-bold ph-calendar-check" style="font-size: 24px;"></i>
                            </div>
                            <div>
                                <p
                                    style="margin: 0; font-size: 12px; font-weight: 300; color: #475569; line-height: 1.5;">
                                    กิจกรรมที่เข้าร่วม/ครั้ง</p>
                                <p style="margin: 0; font-size: 24px; font-weight: 300; color: #c2410c; line-height: 1.5; padding-top: 2px;"
                                    id="pdf-total-count">0</p>
                            </div>
                        </div>
                        <div
                            style="flex: 1; background: linear-gradient(to right, #fff7ed, #ffffff); padding: 15px; border-radius: 12px; border: 1px solid #fed7aa; display: flex; align-items: center; gap: 15px;">
                            <div
                                style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; border-radius: 10px; color: #ea580c;">
                                <i class="ph-bold ph-clock" style="font-size: 24px;"></i>
                            </div>
                            <div>
                                <p
                                    style="margin: 0; font-size: 12px; font-weight: 300; color: #475569; line-height: 1.5;">
                                    คะแนนสะสมรวม/แต้ม</p>
                                <p style="margin: 0; font-size: 24px; font-weight: 300; color: #c2410c; line-height: 1.5; padding-top: 2px;"
                                    id="pdf-total-points">0</p>
                            </div>
                        </div>
                    </div>

                    <h4
                        style="font-size: 16px; font-weight: 300; color: #431407; margin-bottom: 15px; display: flex; align-items: center; gap: 8px; line-height: 1.5; padding-top: 2px;">
                        <i class="ph-fill ph-list-dashes" style="color: #ea580c;"></i> รายการกิจกรรม
                    </h4>
                </div>
                <div style="border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 20px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #475569; color: white; text-align: left;">
                                <th
                                    style="padding: 10px 15px; font-size: 13px; font-weight: 300; width: 25%; line-height: 1.5;">
                                    วันที่</th>
                                <th
                                    style="padding: 10px 15px; font-size: 13px; font-weight: 300; width: 60%; line-height: 1.5;">
                                    ชื่อกิจกรรม</th>
                                <th
                                    style="padding: 10px 15px; font-size: 13px; font-weight: 300; text-align: center; width: 15%; line-height: 1.5;">
                                    คะแนน</th>
                            </tr>
                        </thead>
                        <tbody id="pdf-history-tbody">
                            <!-- Rows -->
                        </tbody>
                    </table>
                </div>

                <div id="pdf-footer-container">
                    <div style="display: flex; align-items: center; gap: 5px; color: #94a3b8; font-size: 12px;">
                        <i class="ph-fill ph-shield-check" style="font-size: 16px;"></i>
                        เอกสารฉบับนี้ออกโดยระบบจัดการกิจกรรมนักศึกษา
                    </div>
                    <div style="text-align: center;">
                        <div style="width: 200px; border-bottom: 1px dashed #64748b; margin: 0 auto 10px auto;"></div>
                        <p style="font-size: 15px; font-weight: 300; color: #1e293b; margin: 0; min-width: 200px;">
                            (&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)
                        </p>
                        <p style="font-size: 12px; color: #64748b; margin-top: 4px;" id="pdf-date-issued"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="pdf-render-container" style="display:none;">
        <div id="pdf-render-target" class="bg-white"
            style="padding: 10px; color: #1e293b; font-family: 'Prompt', sans-serif; box-sizing: border-box;"></div>
    </div>

    <!-- Login Section -->
    <div id="login-section"
        class="lp-card rounded-2xl p-6 sm:p-8 md:p-10 max-w-3xl mx-auto mb-10 transition-all">
        <div class="flex items-center justify-between gap-3 mb-4">
            <div>
                <h3 class="text-lg sm:text-xl font-bold lp-text-title">ค้นหาประวัตินักศึกษา</h3>
                <p class="text-xs sm:text-sm lp-text-muted mt-0.5">กรอกรหัสนักศึกษาเพื่อดูชั่วโมงกิจกรรมและเกณฑ์จบหลักสูตร</p>
            </div>
            <span class="lp-badge-indigo px-2.5 py-1 rounded-md text-[11px] uppercase tracking-wider hidden sm:inline-flex">Student Lookup</span>
        </div>
        <form id="inlineLoginForm" onsubmit="handleInlineLogin(event)" class="flex flex-col md:flex-row gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                    <i class="ph-bold ph-identification-card text-xl text-indigo-600 dark:text-indigo-400"></i>
                </div>
                <input type="text" id="inlineStudentId" required placeholder="กรุณากรอกรหัสนักศึกษา"
                    class="lp-input w-full pl-11 pr-4 py-3.5 rounded-xl text-base sm:text-lg transition-all placeholder:text-slate-400 dark:placeholder:text-slate-500">
            </div>
            <button type="submit" id="inlineLoginBtn"
                class="lp-btn-primary w-full md:w-auto px-8 py-3.5 rounded-xl flex items-center justify-center gap-2 shrink-0 min-w-[150px] cursor-pointer">
                <i class="ph-bold ph-magnifying-glass text-lg"></i> <span>ค้นหาข้อมูล</span>
            </button>
        </form>
    </div>

    <!-- Gamified Profile Section -->
    <div id="profile-section" style="display: none;"
        class="lp-surface rounded-2xl p-5 sm:p-6 md:p-8 mb-8 relative overflow-hidden fade-in w-full">

        <div class="flex flex-col md:flex-row gap-6 sm:gap-8 items-stretch md:items-start relative z-10 w-full">
            <!-- Profile Avatar -->
            <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-2xl lp-subcard flex items-center justify-center relative flex-shrink-0 group overflow-visible mx-auto md:mx-0"
                style="width: 128px; height: 128px;">
                <div id="profile-main-avatar"
                    class="w-24 h-24 flex items-center justify-center z-10 transition-transform duration-300 group-hover:scale-105"
                    style="width: 96px; height: 96px;"></div>
                <div
                    class="absolute -bottom-3 lp-surface lp-text-title font-semibold px-3.5 py-1 rounded-full text-xs whitespace-nowrap z-20 flex items-center gap-1.5">
                    <span id="profile-level-icon"></span>
                    <span id="profile-level">Archer</span>
                </div>
            </div>

            <!-- Info -->
            <div class="flex-1 w-full text-center md:text-left min-w-0">
                <p class="lp-text-muted text-xs uppercase tracking-wider mb-1">ข้อมูลนักศึกษา</p>
                <div class="flex items-center justify-center md:justify-start gap-2.5 mb-2.5">
                    <h2 id="profile-student-id" class="text-3xl sm:text-4xl font-bold lp-text-title tabular-nums tracking-tight"></h2>
                    <button type="button" onclick="logoutHistory()"
                        class="lp-btn-secondary p-2 rounded-lg transition-colors cursor-pointer"
                        title="ออกจากระบบ">
                        <i class="ph-bold ph-sign-out text-base"></i>
                    </button>
                </div>

                <div
                    class="lp-subcard inline-flex items-center gap-2 px-3.5 py-1.5 rounded-lg mb-6">
                    <div class="w-2 h-2 rounded-full bg-emerald-500"></div>
                    <span id="profile-student-name" class="lp-text-title font-semibold text-xs sm:text-sm"></span>
                </div>

                <!-- สรุปความคืบหน้ากิจกรรมที่เข้าร่วม -->
                <div class="mb-6 w-full">
                    <div
                        class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 lg:gap-5 items-stretch w-full">
                        <!-- คอลัมน์ที่ 1: ส่วนหัวข้อและป้ายภาคเรียน -->
                        <div class="flex flex-col justify-center py-2 pr-2">
                            <h3
                                class="text-base sm:text-lg md:text-xl font-bold lp-text-title tracking-tight">
                                สรุปความคืบหน้ากิจกรรมที่เข้าร่วม
                            </h3>
                            <div class="mt-2.5">
                                <span id="student-type-badge"
                                    class="lp-badge-indigo inline-flex items-center px-3 py-1 rounded-md text-xs">ภาคปกติ</span>
                            </div>
                        </div>

                        <!-- กล่องที่ 1: กิจกรรมบังคับ -->
                        <div
                            class="lp-card rounded-2xl p-5 flex flex-col justify-between relative overflow-hidden group">
                            <div class="flex items-start justify-between mb-4 relative z-10">
                                <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center text-xl shrink-0">
                                    <i class="ph-bold ph-push-pin"></i>
                                </div>
                                <div class="text-right">
                                    <h4 class="font-semibold lp-text-body text-sm">กิจกรรมบังคับ</h4>
                                    <div
                                        class="lp-badge-rose mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md">
                                        <i class="ph-bold ph-push-pin text-xs"></i>
                                        <span id="summary-mand-target-badge"
                                            class="text-[10px] font-semibold uppercase tracking-wide">เป้าหมายชั้นปี</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-end justify-between mb-3 relative z-10">
                                <div class="flex items-baseline gap-1.5">
                                    <span id="summary-mandatory-count"
                                        class="text-3xl sm:text-4xl font-bold lp-text-title tabular-nums tracking-tight">0</span>
                                </div>
                                <span id="summary-mandatory-percent"
                                    class="lp-badge-rose px-2.5 py-0.5 rounded-md text-xs mb-1">0%</span>
                            </div>

                            <div
                                class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden border border-slate-200 dark:border-slate-700 relative z-10">
                                <div id="summary-mandatory-bar"
                                    class="h-full rounded-full transition-all duration-700 ease-out"
                                    style="background-color: #e11d48; width: 0%;"></div>
                            </div>
                        </div>

                        <!-- กล่องที่ 2: กิจกรรมทางเลือก -->
                        <div
                            class="lp-card rounded-2xl p-5 flex flex-col justify-between relative overflow-hidden group">
                            <div class="flex items-start justify-between mb-4 relative z-10">
                                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-xl shrink-0">
                                    <i class="ph-bold ph-star"></i>
                                </div>
                                <div class="text-right">
                                    <h4 class="font-semibold lp-text-body text-sm">กิจกรรมทางเลือก</h4>
                                    <div
                                        class="lp-badge-indigo mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-md">
                                        <i class="ph-bold ph-star text-xs"></i>
                                        <span id="summary-elec-target-badge"
                                            class="text-[10px] font-semibold uppercase tracking-wide">เป้าหมายชั้นปี</span>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-end justify-between mb-3 relative z-10">
                                <div class="flex items-baseline gap-1.5">
                                    <span id="summary-elective-count"
                                        class="text-3xl sm:text-4xl font-bold lp-text-title tabular-nums tracking-tight">0</span>
                                </div>
                                <span id="summary-elective-percent"
                                    class="lp-badge-indigo px-2.5 py-0.5 rounded-md text-xs mb-1">0%</span>
                            </div>

                            <div
                                class="w-full h-2.5 bg-slate-100 dark:bg-slate-800 rounded-full overflow-hidden border border-slate-200 dark:border-slate-700 relative z-10">
                                <div id="summary-elective-bar"
                                    class="h-full rounded-full transition-all duration-700 ease-out"
                                    style="background-color: #4f46e5; width: 0%;"></div>
                            </div>
                        </div>

                        <!-- กล่องที่ 3: สถานะความคืบหน้า -->
                        <div id="summary-status-card"
                            class="bg-slate-900 dark:bg-[#111114] border border-slate-800 text-white rounded-2xl p-5 flex flex-col justify-between relative overflow-hidden group">

                            <div class="flex items-start justify-between mb-4 relative z-10">
                                <div id="summary-status-icon"
                                    class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center text-xl shrink-0">
                                    <i class="ph-bold ph-hourglass"></i>
                                </div>
                                <span id="summary-status-badge"
                                    class="px-2.5 py-1 bg-slate-800 border border-slate-700 text-slate-200 rounded-md text-[11px] font-semibold tracking-wider uppercase">IN
                                    PROGRESS</span>
                            </div>

                            <div class="relative z-10 mt-2">
                                <h4 id="summary-status-title" class="text-xl font-bold mb-1 tracking-tight text-white">
                                    ยังไม่ผ่านเกณฑ์</h4>
                                <p id="summary-status-subtitle"
                                    class="text-xs font-normal text-slate-300 leading-relaxed">
                                    เข้าร่วมกิจกรรมเพิ่มเติมเพื่อให้ครบตามข้อกำหนด</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Progress Bar Card -->
                <div class="w-full mt-2 col-span-1 sm:col-span-2 lg:col-span-4 fade-in">
                    <div
                        class="lp-card rounded-2xl p-5 sm:p-6 md:p-7 w-full">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-8 w-full">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0">
                                    <i class="ph-bold ph-trend-up text-lg"></i>
                                </div>
                                <div class="min-w-0">
                                    <h4
                                        class="text-base sm:text-lg font-bold lp-text-title tracking-tight leading-snug">
                                        ความคืบหน้าสู่ระดับถัดไป
                                    </h4>
                                    <p class="text-xs sm:text-sm font-normal lp-text-muted mt-0.5">
                                        สะสมกิจกรรมเพื่ออัปเลเวล
                                    </p>
                                </div>
                            </div>
                            <div class="self-start sm:self-auto shrink-0">
                                <span id="profile-progress-text"
                                    class="lp-subcard inline-flex items-center px-3.5 py-1.5 lp-text-title rounded-xl text-sm font-semibold tabular-nums">
                                    0 / 100
                                </span>
                            </div>
                        </div>

                        <!-- Progress Track -->
                        <div class="w-full pt-8 pb-3">
                            <div
                                class="w-full h-4 sm:h-5 bg-slate-100 dark:bg-slate-800 rounded-full relative border border-slate-200 dark:border-slate-700">
                                <!-- Progress Fill -->
                                <div id="profile-progress-bar"
                                    class="h-full rounded-full transition-all duration-700 ease-out relative"
                                    style="background-color: #10b981; width: 0%;"></div>
                                <!-- Avatar Sprite on top of bar -->
                                <div id="pokemon-sprite"
                                    class="absolute -top-9 sm:-top-11 transition-all duration-1000 ease-out z-20 flex justify-center drop-shadow-xl"
                                    style="left: 0%; transform: translateX(-50%);">
                                    <div id="avatar-sprite-container"
                                        class="w-14 h-14 sm:w-16 sm:h-16 flex items-center justify-center hover:scale-110 hover:-translate-y-1 transition-transform cursor-pointer">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Criteria Summary Card -->
                <div class="w-full mt-4 col-span-1 sm:col-span-2 lg:col-span-4 fade-in">
                    <div
                        class="lp-card rounded-2xl p-5 sm:p-6 md:p-7 relative overflow-hidden w-full">

                        <div
                            class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-5 pb-4 border-b border-slate-200 dark:border-slate-800 w-full">
                            <div class="min-w-0 flex-1">
                                <h4 class="text-base sm:text-lg font-bold lp-text-title leading-snug">
                                    <span class="inline-block">เกณฑ์คุณสมบัติผู้มีสิทธิ</span>
                                    <span class="inline-block">เข้ารับการฝึกประสบการณ์วิชาชีพ</span>
                                </h4>
                                <p class="text-xs sm:text-sm lp-text-muted font-normal mt-0.5">
                                    ตามข้อกำหนดของหลักสูตรที่เปิดสอนโดยคณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                                </p>
                            </div>
                            <button type="button" onclick="openCurriculumModal()"
                                class="lp-btn-primary w-full sm:w-auto shrink-0 px-4 py-2.5 rounded-xl text-xs sm:text-sm flex items-center justify-center gap-2 cursor-pointer">
                                <i class="ph-bold ph-list-numbers text-base"></i>
                                <span>ดูรายชื่อกิจกรรมทั้งหมด</span>
                            </button>
                        </div>

                        <!-- Student's Specific Year Requirement Card -->
                        <div id="user-year-criteria-box"
                            class="mb-4 p-4 sm:p-5 rounded-2xl bg-slate-900 dark:bg-[#111114] border border-slate-800 text-white relative overflow-hidden w-full">

                            <div
                                class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 relative z-10 w-full">
                                <div class="flex items-start sm:items-center gap-3 w-full min-w-0">
                                    <div class="min-w-0 flex-1">
                                        <h4 id="user-specific-year-title"
                                            class="text-base sm:text-lg font-bold text-white tracking-tight leading-snug">
                                            <span
                                                class="whitespace-nowrap">ข้อกำหนดสำหรับนักศึกษาของคุณ:</span><br><span
                                                class="whitespace-nowrap">ชั้นปีที่ 1 (หลักสูตร 4 ปี)</span>
                                        </h4>
                                        <p id="user-specific-year-subtitle"
                                            class="text-[11px] sm:text-xs font-normal mt-1 flex items-center gap-1.5 flex-wrap text-amber-300">
                                            <i class="ph-bold ph-lightning"></i>
                                            <span>สิทธิพิเศษในการฝึกประสบการณ์วิชาชีพ
                                                ตามเกณฑ์ชั้นปีปัจจุบันของคุณ</span>
                                        </p>
                                    </div>
                                </div>

                                <div
                                    class="w-full lg:w-auto grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-nowrap items-stretch sm:items-center gap-2.5 shrink-0">
                                    <!-- กิจกรรมบังคับ Card -->
                                    <div class="w-full sm:w-auto sm:min-w-[125px] px-3.5 py-2.5 rounded-xl text-center bg-rose-950/80 border border-rose-500/60">
                                        <span class="block text-[10px] font-semibold uppercase tracking-wider mb-0.5 text-rose-300">กิจกรรมบังคับ</span>
                                        <span id="user-specific-mand-val"
                                            class="text-lg sm:text-xl font-bold text-white tabular-nums tracking-tight block">7
                                            กิจกรรม</span>
                                    </div>
                                    <!-- กิจกรรมทางเลือก Card -->
                                    <div class="w-full sm:w-auto sm:min-w-[130px] px-3.5 py-2.5 rounded-xl text-center bg-indigo-950/80 border border-indigo-500/60">
                                        <span class="block text-[10px] font-semibold uppercase tracking-wider mb-0.5 text-indigo-300">กิจกรรมทางเลือก</span>
                                        <span id="user-specific-elec-val"
                                            class="text-lg sm:text-xl font-bold text-white tabular-nums tracking-tight block">ไม่น้อยกว่า
                                            9</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Equivalence Rule Note -->
                        <div class="px-3.5 py-2.5 sm:px-4 sm:py-3 rounded-xl flex items-center gap-2.5 w-full text-left bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/70">
                            <div class="w-6 h-6 rounded-md bg-amber-600 text-white flex items-center justify-center shrink-0">
                                <i class="ph-bold ph-arrows-left-right text-xs"></i>
                            </div>
                            <div class="text-xs sm:text-sm leading-normal w-full min-w-0 lp-text-body">
                                <span class="font-bold text-amber-800 dark:text-amber-300 mr-1">กติกาการชดเชย:</span>
                                <span>หากไม่สามารถเข้าร่วมกิจกรรมบังคับได้ สามารถใช้ <strong
                                        class="font-semibold text-rose-600 dark:text-rose-400">กิจกรรมทางเลือก 2 กิจกรรม</strong> เพื่อชดเชย
                                    <strong class="font-semibold text-indigo-600 dark:text-indigo-400">กิจกรรมบังคับ 1 กิจกรรม</strong></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3-Month Transcript Certificate Request History (Authenticated Only) -->
        <div id="activity-transcript-history-box" class="mb-8 hidden fade-in w-full"></div>

        <!-- History List Section -->
        <div id="history-section" style="display: none;" class="mb-10 fade-in w-full">
            <h3 class="text-lg sm:text-xl font-bold lp-text-title mb-5 flex items-center gap-2">
                <i class="ph-fill ph-list-dashes text-indigo-600 dark:text-indigo-400"></i> ประวัติการเข้าร่วมกิจกรรม
            </h3>

            <div id="history-list-container" class="space-y-4">
                <!-- App-like List Items will go here -->
            </div>
        </div>
    </div>

    <span id="stat-count" class="hidden">0</span>
    <span id="stat-hours" class="hidden">0</span>

    <script src="assets/js/transcriptHistory.js?v=<?= time() ?>"></script>
    <script>
        function escapeHtml(unsafe) {
            return (unsafe || '').toString()
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;");
        }

        function normalizeAvatarIndex(value) {
            const parsed = Number.parseInt(value, 10);
            if (!Number.isFinite(parsed) || parsed < 0) {
                return 0;
            }

            const variantsCount = (
                typeof AvatarGenerator !== 'undefined' &&
                typeof AvatarGenerator.getVariantsCount === 'function'
            ) ? AvatarGenerator.getVariantsCount() : 140;

            return variantsCount > 0 ? parsed % variantsCount : parsed;
        }

        function getActivityPoints(activity) {
            const parsed = Number.parseInt(activity?.points, 10);
            return Number.isFinite(parsed) ? parsed : 0;
        }

        const ACTIVITY_IS_ADMIN = <?= $activityIsAdminSession ? 'true' : 'false' ?>;
        const PHP_SESSION_STUDENT = <?= json_encode($activitySessionStudent, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const ACTIVITY_API_URL = <?= json_encode(app_url('api/index.php')) ?>;
        let studentId = '';
        window.currentTranscriptHistory = null;

        function renderActivityTranscriptHistoryBox() {
            if (typeof TranscriptHistoryHelper === 'undefined') return;
            const container = document.getElementById('activity-transcript-history-box');
            const activeSid = studentId || (window.currentStudent && window.currentStudent.id) || '';
            const isAuthed = Boolean(
                activeSid && (
                    ACTIVITY_IS_ADMIN
                    || (window.currentStudent && window.currentStudent.is_authenticated)
                    || (PHP_SESSION_STUDENT && PHP_SESSION_STUDENT.id === activeSid)
                )
            );
            const pdfUrl = ACTIVITY_API_URL + '?action=exportTranscriptPDF&student_id=' + encodeURIComponent(activeSid);
            TranscriptHistoryHelper.renderPanel(container, window.currentTranscriptHistory, {
                theme: 'activity',
                isAuthenticated: isAuthed,
                pdfUrl: pdfUrl,
                onTriggerPdf: function (ev) {
                    if (ev) ev.preventDefault();
                    exportTranscriptPDF(ev);
                }
            });
        }

        function restoreStudentSession() {
            const studentData = sessionStorage.getItem('digit_student');
            if (studentData && studentData !== 'null') {
                try {
                    const parsed = JSON.parse(studentData);
                    if (parsed && typeof parsed === 'object' && parsed.id) {
                        if (PHP_SESSION_STUDENT && PHP_SESSION_STUDENT.id && !parsed.is_authenticated && !ACTIVITY_IS_ADMIN) {
                            window.currentStudent = { ...PHP_SESSION_STUDENT };
                            studentId = PHP_SESSION_STUDENT.id;
                            sessionStorage.setItem('digit_student', JSON.stringify(window.currentStudent));
                            return true;
                        }
                        if (PHP_SESSION_STUDENT && PHP_SESSION_STUDENT.id === parsed.id) {
                            parsed.is_authenticated = true;
                        }
                        if (ACTIVITY_IS_ADMIN) {
                            parsed.is_authenticated = true;
                        }
                        window.currentStudent = parsed;
                        studentId = parsed.id;
                        return true;
                    }
                } catch (e) { }
                sessionStorage.removeItem('digit_student');
            }

            if (PHP_SESSION_STUDENT && PHP_SESSION_STUDENT.id) {
                window.currentStudent = { ...PHP_SESSION_STUDENT };
                studentId = PHP_SESSION_STUDENT.id;
                sessionStorage.setItem('digit_student', JSON.stringify(window.currentStudent));
                return true;
            }

            return false;
        }

        async function handleInlineLogin(e) {
            e.preventDefault();
            const id = document.getElementById('inlineStudentId').value.trim();
            if (!id) return;

            const btn = document.getElementById('inlineLoginBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-xl"></i> กำลังโหลด';
            btn.disabled = true;

            try {
                const fd = new FormData();
                fd.append('action', 'getMyActivities');
                fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                fd.append('student_id', id);
                const res = await fetch('api/index.php', { method: 'POST', body: fd });
                const result = await res.json();

                if (result.success && result.student_info && result.student_info.student_id) {
                    const info = result.student_info;
                    const displayName = `${info.first_name || ''} ${info.last_name || ''}`.trim() || 'ไม่มีชื่อ';
                    window.currentStudent = {
                        id: info.student_id,
                        name: displayName,
                        major: info.major || 'ไม่ระบุสาขา',
                        avatar_index: info.avatar_index ?? 0,
                        is_authenticated: Boolean(info.is_authenticated)
                    };
                    studentId = info.student_id;
                    sessionStorage.setItem('digit_student', JSON.stringify(window.currentStudent));

                    loadHistory();
                } else {
                    Swal.fire({ icon: 'error', title: 'ไม่พบข้อมูล', text: 'ไม่พบรหัสนักศึกษานี้ในระบบ' });
                }
            } catch (error) {
                Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'ไม่สามารถเชื่อมต่อระบบได้' });
            } finally {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        }

        function logoutHistory() {
            sessionStorage.removeItem('digit_student');
            studentId = '';
            window.currentStudent = null;
            window.currentTranscriptHistory = null;
            renderActivityTranscriptHistoryBox();
            document.getElementById('login-section').style.display = 'block';
            document.getElementById('profile-section').style.display = 'none';
            document.getElementById('history-section').style.display = 'none';

            document.getElementById('inlineStudentId').value = '';
        }

        async function loadHistory() {
            if (!studentId) {
                restoreStudentSession();
            }

            if (studentId) {
                document.getElementById('login-section').style.display = 'none';
                document.getElementById('profile-section').style.display = 'block';
                document.getElementById('history-section').style.display = 'block';

                // Set student info
                document.getElementById('profile-student-id').innerText = window.currentStudent.id;
                document.getElementById('profile-student-name').innerText = window.currentStudent.name || 'ไม่มีชื่อ';

                // Force session refresh if avatar_index is missing
                if (window.currentStudent.avatar_index === undefined) {
                    logoutHistory();
                    Swal.fire({ icon: 'info', title: 'อัปเดตระบบ', text: 'กรุณาเข้าสู่ระบบใหม่อีกครั้งเพื่อรับตัวละครของคุณ', confirmButtonText: 'เข้าสู่ระบบ' });
                    return;
                }

                // Set unique random avatar using Student ID as the seed
                const studentIdSeed = window.currentStudent.id;
                const jobName = AvatarGenerator.getJobName(studentIdSeed);

                document.getElementById('avatar-sprite-container').innerHTML = AvatarGenerator.renderStudentAvatar(studentIdSeed, 48);
                document.getElementById('profile-main-avatar').innerHTML = AvatarGenerator.renderStudentAvatar(studentIdSeed, 96);
                document.getElementById('profile-level').innerText = jobName;
            } else {
                document.getElementById('login-section').style.display = 'block';
                document.getElementById('profile-section').style.display = 'none';
                document.getElementById('history-section').style.display = 'none';

                return;
            }

            const tbody = document.getElementById('history-list-container');
            tbody.innerHTML = `<div class="py-12 text-center text-slate-500 font-light bg-white rounded-3xl border border-slate-100 shadow-sm"><i class="ph-bold ph-spinner animate-spin text-3xl mb-3 text-blue-500"></i><br>กำลังโหลดประวัติ...</div>`;

            try {
                const fd = new FormData();
                fd.append('action', 'getMyActivities');
                fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                fd.append('student_id', studentId);

                const res = await fetch('api/index.php', { method: 'POST', body: fd });
                const result = await res.json();

                if (result.success && result.data) {
                    if (result.student_info && result.student_info.student_id) {
                        const sInfo = result.student_info;
                        const refreshedName = `${sInfo.first_name || ''} ${sInfo.last_name || ''}`.trim() || 'ไม่มีชื่อ';
                        window.currentStudent = {
                            ...(window.currentStudent || {}),
                            id: sInfo.student_id,
                            name: refreshedName,
                            major: sInfo.major || 'ไม่ระบุสาขา',
                            avatar_index: sInfo.avatar_index ?? (window.currentStudent?.avatar_index ?? 0),
                            is_authenticated: Boolean(sInfo.is_authenticated)
                        };
                        sessionStorage.setItem('digit_student', JSON.stringify(window.currentStudent));
                        const nameEl = document.getElementById('profile-student-name');
                        if (nameEl) nameEl.innerText = refreshedName;
                    }
                    window.currentTranscriptHistory = result.transcript_history || null;
                    renderActivityTranscriptHistoryBox();
                    const count = result.data.length;
                    let hours = 0;
                    let points = 0;
                    result.data.forEach(evt => {
                        hours += parseFloat(evt.hours || 0);
                        points += getActivityPoints(evt);
                    });

                    document.getElementById('stat-count').innerText = count;
                    document.getElementById('stat-hours').innerText = hours;
                    const levelIndex = Math.floor(points / 100);
                    const levelData = [
                        { name: 'Archer', icon: '<i class="ph-bold ph-crosshair text-emerald-500 mr-1"></i>' },
                        { name: 'Thief', icon: '<i class="ph-bold ph-mask-happy text-purple-500 mr-1"></i>' },
                        { name: 'Mage', icon: '<i class="ph-bold ph-magic-wand text-blue-500 mr-1"></i>' },
                        { name: 'Swordsman', icon: '<i class="ph-bold ph-sword text-red-500 mr-1"></i>' },
                        { name: 'Acolyte', icon: '<i class="ph-bold ph-sparkle text-yellow-500 mr-1"></i>' }
                    ];
                    const currentLevel = levelData[Math.min(levelIndex, levelData.length - 1)];
                    const currentLevelPoints = points % 100;
                    const nextLevelPoints = 100;
                    const progressPercent = Math.min((currentLevelPoints / nextLevelPoints) * 100, 100);

                    const elLevelIcon = document.getElementById('profile-level-icon');
                    const elLevelName = document.getElementById('profile-level');
                    const elProfileCount = document.getElementById('profile-count');
                    const elProfilePoints = document.getElementById('profile-points');
                    const elProgText = document.getElementById('profile-progress-text');
                    const elProgBar = document.getElementById('profile-progress-bar');
                    const elSprite = document.getElementById('pokemon-sprite');

                    if (elLevelIcon) elLevelIcon.innerHTML = currentLevel.icon;
                    if (elLevelName) elLevelName.innerText = currentLevel.name;
                    if (elProfileCount) elProfileCount.innerText = count;
                    if (elProfilePoints) elProfilePoints.innerText = points;
                    if (elProgText) elProgText.innerText = `${currentLevelPoints} / ${nextLevelPoints}`;

                    setTimeout(() => {
                        if (elProgBar) elProgBar.style.width = `${progressPercent}%`;
                        if (elSprite) elSprite.style.left = `${progressPercent}%`;
                    }, 100);

                    if (count > 0) {
                        const renderCard = (event) => {
                            let formattedDate = '-';
                            const targetDate = event.date || event.checkin_time;
                                if (targetDate) {
                                const dateParts = targetDate.split(' ')[0].split('-');
                                if (dateParts.length === 3) {
                                    const y = parseInt(dateParts[0]) + 543;
                                    const m = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'][parseInt(dateParts[1]) - 1];
                                    formattedDate = `${parseInt(dateParts[2])} ${m} ${y}`;
                                }
                            }

                            const safeTitle = escapeHtml(event.title);
                            const safeLocation = (event.location && event.location.trim()) ? escapeHtml(event.location.trim()) : 'ไม่ระบุสถานที่';

                            return `
                        <div class="lp-card rounded-2xl p-4 sm:p-5 transition-all duration-200 flex flex-row items-center justify-between gap-3 group relative overflow-hidden h-full">
                            <!-- Hover Accent Bar -->
                            <div class="absolute top-0 left-0 w-1 h-full bg-indigo-600 opacity-0 group-hover:opacity-100 transition-opacity duration-200"></div>
                            
                            <div class="relative z-10 flex flex-row items-center gap-3.5 sm:gap-4 w-full min-w-0 flex-1">
                                <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl lp-badge-indigo flex items-center justify-center shrink-0 group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                                    <i class="ph-bold ph-check text-lg sm:text-xl"></i>
                                </div>
                                <div class="min-w-0 flex-1 w-full">
                                    <h3 class="font-bold lp-text-title text-sm sm:text-base mb-1.5 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors w-full tracking-tight" title="${safeTitle}">${safeTitle}</h3>
                                    <div class="flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-2.5 lp-text-muted text-xs w-full overflow-hidden">
                                        <div class="lp-subcard flex items-center gap-1.5 shrink-0 lp-text-body px-2.5 py-1 rounded-lg">
                                            <i class="ph-bold ph-calendar-blank text-indigo-600 dark:text-indigo-400"></i> 
                                            <span class="tabular-nums font-medium">${formattedDate}</span>
                                        </div>
                                        <div class="lp-subcard flex items-center gap-1.5 lp-text-body px-2.5 py-1 rounded-lg min-w-0 max-w-full">
                                            <i class="ph-bold ph-map-pin text-rose-600 dark:text-rose-400 shrink-0"></i> 
                                            <span class="truncate font-medium" title="สถานที่: ${safeLocation}">สถานที่: ${safeLocation}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>`;
                        };

                        const renderSection = (title, iconClass, badgeBg, badgeText, list, inlineStyle = '') => {
                            let styleAttr = inlineStyle ? ` style="background: ${inlineStyle};"` : '';
                            let secHtml = `
                        <div class="mb-10 relative z-10">
                            <div class="flex items-center justify-between gap-2 sm:gap-4 mb-4 border-b border-slate-200 dark:border-slate-800 pb-3.5 w-full">
                                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1 mr-2">
                                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl ${badgeBg} ${badgeText} flex items-center justify-center text-base sm:text-lg shrink-0"${styleAttr}>
                                        <i class="ph-bold ${iconClass}"></i>
                                    </div>
                                    <h4 class="text-base sm:text-lg md:text-xl font-bold lp-text-title tracking-tight sm:whitespace-nowrap min-w-0">
                                        ${title}
                                    </h4>
                                </div>
                                <div class="shrink-0">
                                    <span class="lp-subcard inline-flex items-center gap-1.5 px-3 py-1 rounded-lg text-xs font-semibold lp-text-title tabular-nums">
                                        <span>ทั้งหมด</span> <span>${list.length}</span> <span>รายการ</span>
                                    </span>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5 sm:gap-4">
                        `;
                            if (list && list.length > 0) {
                                list.forEach(event => {
                                    secHtml += renderCard(event);
                                });
                            } else {
                                secHtml += `
                                <div class="lp-surface col-span-1 lg:col-span-2 rounded-2xl p-10 text-center lp-text-muted border-dashed mb-4 flex flex-col items-center justify-center h-[200px]">
                                    <div class="w-16 h-16 lp-subcard rounded-full flex items-center justify-center mb-3 lp-text-muted"><i class="ph-fill ph-ghost text-3xl"></i></div>
                                    <span class="text-base font-semibold lp-text-title">ยังไม่มีประวัติกิจกรรม</span>
                                    <span class="text-xs lp-text-muted mt-1">กิจกรรมที่คุณเข้าร่วมจะแสดงผลที่นี่</span>
                                </div>
                            `;
                            }
                            secHtml += `</div></div>`;
                            return secHtml;
                        };

                        const categorized = result.categorized || {
                            mandatory: result.data.filter(e => e.type === 'mandatory'),
                            elective: result.data.filter(e => e.type === 'elective'),
                            other: result.data.filter(e => !['mandatory', 'elective'].includes(e.type))
                        };

                        const mandCount = (categorized.mandatory || []).length;
                        const elecCount = (categorized.elective || []).length;

                        // 3-Stage Curriculum Progression (Year 1, Year 2 cumulative, Year 3 cumulative)
                        const stages = [
                            { name: "ขั้นที่ 1 (เกณฑ์ชั้นปีที่ 1)", m: 7, e: 9 },
                            { name: "ขั้นที่ 2 (เกณฑ์ชั้นปีที่ 2)", m: 10, e: 19 },
                            { name: "ขั้นที่ 3 (ครบหลักสูตร 4 ปี)", m: 11, e: 30 }
                        ];

                        let currentStageIndex = 0;
                        for (let i = 0; i < stages.length; i++) {
                            const st = stages[i];
                            const mPct = Math.min(Math.round((mandCount / st.m) * 100), 100);
                            const ePct = Math.min(Math.round((elecCount / st.e) * 100), 100);

                            const missingM = Math.max(0, st.m - mandCount);
                            const reqE = st.e + (missingM * 2);
                            const passed = elecCount >= reqE;

                            const elMandText = document.getElementById(`stage-mand-${i + 1}`);
                            const elElecText = document.getElementById(`stage-elec-${i + 1}`);
                            const elMandPct = document.getElementById(`stage-mand-pct-${i + 1}`);
                            const elElecPct = document.getElementById(`stage-elec-pct-${i + 1}`);
                            const elMandBar = document.getElementById(`stage-mand-bar-${i + 1}`);
                            const elElecBar = document.getElementById(`stage-elec-bar-${i + 1}`);
                            const elStatus = document.getElementById(`stage-status-${i + 1}`);
                            const elCard = document.getElementById(`stage-card-${i + 1}`);

                            if (elMandText) elMandText.innerText = `${mandCount} / ${st.m}`;
                            if (elElecText) elElecText.innerText = `${elecCount} / ${st.e}`;
                            if (elMandPct) elMandPct.innerText = `${mPct}%`;
                            if (elElecPct) elElecPct.innerText = `${ePct}%`;

                            setTimeout(() => {
                                if (elMandBar) elMandBar.style.width = `${mPct}%`;
                                if (elElecBar) elElecBar.style.width = `${ePct}%`;
                            }, 150);

                            if (passed) {
                                currentStageIndex = i + 1;
                                if (elStatus) {
                                    elStatus.innerText = "✅ ผ่านเกณฑ์ขั้นนี้แล้ว";
                                    elStatus.className = "text-xs font-light text-emerald-400";
                                }
                                if (elCard) elCard.className = "p-4 rounded-xl bg-emerald-950/40 border-2 border-emerald-500/50 flex flex-col justify-between relative overflow-hidden";
                            } else if (i === currentStageIndex) {
                                if (elStatus) {
                                    elStatus.innerText = "⏳ กำลังสะสมเกณฑ์";
                                    elStatus.className = "text-xs font-light text-amber-400";
                                }
                                if (elCard) elCard.className = "p-4 rounded-xl bg-blue-950/60 border-2 border-blue-400/80 flex flex-col justify-between relative overflow-hidden shadow-[0_0_20px_rgba(59,130,246,0.3)]";
                            } else {
                                if (elStatus) {
                                    elStatus.innerText = "🔒 รอผ่านขั้นก่อนหน้า";
                                    elStatus.className = "text-xs font-light text-slate-400";
                                }
                                if (elCard) elCard.className = "p-4 rounded-xl bg-white/5 border border-white/10 flex flex-col justify-between relative overflow-hidden opacity-75";
                            }
                        }

                        const badge = document.getElementById('milestone-current-stage-badge');
                        if (badge) {
                            if (currentStageIndex === 0) {
                                badge.innerHTML = `<i class="ph-bold ph-lightning text-amber-400"></i> <span class="text-amber-300">ระดับปัจจุบัน: กำลังสะสมเกณฑ์ ขั้นที่ 1 (ชั้นปี 1)</span>`;
                            } else if (currentStageIndex === 1) {
                                badge.innerHTML = `<i class="ph-bold ph-lightning text-blue-400"></i> <span class="text-blue-300">ระดับปัจจุบัน: ผ่านขั้นที่ 1 แล้ว ➔ กำลังสะสม ขั้นที่ 2 (ชั้นปี 2)</span>`;
                            } else if (currentStageIndex === 2) {
                                badge.innerHTML = `<i class="ph-bold ph-lightning text-purple-400"></i> <span class="text-purple-300">ระดับปัจจุบัน: ผ่านขั้นที่ 2 แล้ว ➔ กำลังสะสม ขั้นที่ 3 (ชั้นปี 3)</span>`;
                            } else {
                                badge.innerHTML = `<i class="ph-fill ph-trophy text-emerald-400"></i> <span class="text-emerald-300">ระดับปัจจุบัน: ผ่านเกณฑ์ครบทั้ง 3 ขั้น (สำเร็จหลักสูตร 4 ปี)</span>`;
                            }
                        }

                        // Determine logged-in student's specific academic year targets (แสดงตามชั้นปีของตนเอง ไม่แสดงปีอื่น)
                        let userYearName = "ชั้นปีที่ 1";
                        let yearMandTarget = 7;
                        let yearElecTarget = 9;
                        if (studentId.startsWith('68')) {
                            userYearName = "ชั้นปีที่ 2";
                            yearMandTarget = 3;
                            yearElecTarget = 10;
                        } else if (studentId.startsWith('67')) {
                            userYearName = "ชั้นปีที่ 3";
                            yearMandTarget = 1;
                            yearElecTarget = 11;
                        } else if (studentId.startsWith('66') || studentId.startsWith('65') || studentId.startsWith('64')) {
                            userYearName = "ชั้นปีที่ 4 (เทียบโอน)";
                            yearMandTarget = 6;
                            yearElecTarget = 12;
                        }

                        // Update summary badges to show ONLY logged-in year target
                        const elMandBadge = document.getElementById('summary-mand-target-badge');
                        const elElecBadge = document.getElementById('summary-elec-target-badge');
                        if (elMandBadge) elMandBadge.innerText = `เป้าหมาย${userYearName}: ${yearMandTarget} กิจกรรม`;
                        if (elElecBadge) elElecBadge.innerText = `เป้าหมาย${userYearName}: ${yearElecTarget} กิจกรรม`;

                        // Update User Specific Year Criteria Box
                        const elYearTitle = document.getElementById('user-specific-year-title');
                        const elYearSub = document.getElementById('user-specific-year-subtitle');
                        const elYearMandVal = document.getElementById('user-specific-mand-val');
                        const elYearElecVal = document.getElementById('user-specific-elec-val');
                        if (elYearTitle) elYearTitle.innerHTML = `<span class="whitespace-nowrap">ข้อกำหนดสำหรับนักศึกษาของคุณ</span><br><span class="whitespace-nowrap">${userYearName} (หลักสูตร 4 ปี)</span>`;
                        if (elYearSub) elYearSub.innerHTML = `<i class="ph-bold ph-lightning"></i> <span>สิทธิพิเศษในการฝึกประสบการณ์วิชาชีพ ตามเกณฑ์ ${userYearName} ปัจจุบันของคุณ</span>`;
                        if (elYearMandVal) elYearMandVal.innerText = `${yearMandTarget} กิจกรรม`;
                        if (elYearElecVal) elYearElecVal.innerText = `ไม่น้อยกว่า ${yearElecTarget}`;

                        // Use student's specific annual target for Bento Boxes and Progress Bar (แสดงตามปี ไปเลยไม่ต้องแสดงให้ปีอื่นรับทราบ)
                        const activeStage = stages[Math.min(currentStageIndex, stages.length - 1)];
                        const targetMand = yearMandTarget;
                        const targetElec = yearElecTarget;

                        const elMand = document.getElementById('summary-mandatory-count');
                        const elElec = document.getElementById('summary-elective-count');
                        const elMandPct = document.getElementById('summary-mandatory-percent');
                        const elElecPct = document.getElementById('summary-elective-percent');
                        const elMandBar = document.getElementById('summary-mandatory-bar');
                        const elElecBar = document.getElementById('summary-elective-bar');

                        if (elMand) elMand.innerText = mandCount;
                        if (elElec) elElec.innerText = elecCount;

                        const mandPctVal = Math.min(Math.round((mandCount / targetMand) * 100), 100);
                        const elecPctVal = Math.min(Math.round((elecCount / targetElec) * 100), 100);

                        if (elMandPct) elMandPct.innerText = `${mandPctVal}% (${mandCount}/${targetMand})`;
                        if (elElecPct) elElecPct.innerText = `${elecPctVal}% (${elecCount}/${targetElec})`;

                        setTimeout(() => {
                            if (elMandBar) elMandBar.style.width = `${mandPctVal}%`;
                            if (elElecBar) elElecBar.style.width = `${elecPctVal}%`;
                        }, 100);

                        const statusCard = document.getElementById('summary-status-card');
                        const statusBadge = document.getElementById('summary-status-badge');
                        const statusTitle = document.getElementById('summary-status-title');
                        const statusSub = document.getElementById('summary-status-subtitle');
                        const statusIcon = document.getElementById('summary-status-icon');

                        if (currentStageIndex >= 3) {
                            if (statusCard) {
                                statusCard.className = "lp-kpi-success rounded-2xl p-5 flex flex-col justify-between relative overflow-hidden group";
                                statusCard.style.background = "";
                            }
                            if (statusBadge) statusBadge.innerText = "ALL STAGES COMPLETED";
                            if (statusTitle) statusTitle.innerText = "ผ่านเกณฑ์ครบ 3 ขั้น";
                            if (statusSub) statusSub.innerText = `คุณสะสมกิจกรรมครบตลอดหลักสูตร ๔ ปีเรียบร้อยแล้ว (บังคับ ${mandCount}/11 | ทางเลือก ${elecCount}/30)`;
                            if (statusIcon) statusIcon.innerHTML = '<i class="ph-bold ph-trophy"></i>';
                        } else {
                            const missingMand = Math.max(0, targetMand - mandCount);
                            if (statusCard) {
                                statusCard.className = "bg-slate-900 dark:bg-[#111114] border border-indigo-500/60 text-white rounded-2xl p-5 flex flex-col justify-between relative overflow-hidden group";
                                statusCard.style.background = "";
                            }
                            if (statusBadge) statusBadge.innerText = `IN PROGRESS (${userYearName})`;
                            if (statusTitle) statusTitle.innerText = `กำลังสะสมเกณฑ์ ${userYearName}`;
                            if (statusSub) statusSub.innerText = `เป้าหมายชั้นปีนี้ของคุณ: บังคับ ${targetMand} กิจกรรม (มีแล้ว ${mandCount}) / ทางเลือก ${targetElec} กิจกรรม (มีแล้ว ${elecCount})`;
                            if (statusIcon) statusIcon.innerHTML = '<i class="ph-bold ph-hourglass"></i>';
                        }

                        let html = '';
                        html += renderSection('กิจกรรมภาคบังคับ', 'ph-shield-check', 'bg-rose-600', 'text-white', categorized.mandatory || [], '');
                        html += renderSection('กิจกรรมทางเลือก', 'ph-star', 'bg-indigo-600', 'text-white', categorized.elective || [], '');
                        html += renderSection('กิจกรรมอื่นๆ', 'ph-squares-four', 'bg-slate-700', 'text-white', categorized.other || [], '');

                        tbody.innerHTML = html;
                    } else {
                        tbody.innerHTML = `<div class="py-16 text-center lp-text-muted font-medium text-base"><i class="ph-duotone ph-ghost text-4xl mb-2"></i><br>ยังไม่มีประวัติกิจกรรมเลย!</div>`;
                    }
                } else {
                    window.currentTranscriptHistory = null;
                    renderActivityTranscriptHistoryBox();
                    tbody.innerHTML = `<div class="py-16 text-center text-rose-600 dark:text-rose-400 font-medium text-base"><i class="ph-duotone ph-warning-circle text-4xl mb-2"></i><br>${escapeHtml(result.message || 'โหลดข้อมูลไม่สำเร็จ')}</div>`;
                }
            } catch (e) {
                window.currentTranscriptHistory = null;
                renderActivityTranscriptHistoryBox();
                tbody.innerHTML = `<div class="py-16 text-center text-rose-600 dark:text-rose-400 font-medium text-base"><i class="ph-duotone ph-warning-circle text-4xl mb-2"></i><br>เกิดข้อผิดพลาดในการโหลดข้อมูล</div>`;
            }
        }

        function exportTranscriptPDF() {
            const loginRedirectUrl = '<?= app_url('portfolio_login.php?redirect=activity') ?>';
            if (!studentId) {
                if (ACTIVITY_IS_ADMIN) {
                    Swal.fire({
                        icon: 'info',
                        title: 'กรุณากรอกรหัสนักศึกษาก่อน',
                        text: 'กรุณาค้นหารหัสนักศึกษาที่ต้องการในช่องค้นหาด้านล่าง แล้วกดปุ่ม Transcript อีกครั้ง',
                        confirmButtonText: 'ตกลง'
                    }).then(() => {
                        const input = document.getElementById('inlineStudentId');
                        if (input) input.focus();
                    });
                    return;
                }
                Swal.fire({
                    icon: 'info',
                    title: 'พิมพ์หนังสือรับรอง (Transcript)',
                    text: 'กรุณาเข้าสู่ระบบ Portfolio ด้วยรหัสผ่านเพื่อดาวน์โหลดไฟล์ Transcript PDF ของคุณ หรือกรอกรหัสนักศึกษาเพื่อดูประวัติก่อน',
                    confirmButtonText: 'เข้าสู่ระบบ Portfolio',
                    showCancelButton: true,
                    cancelButtonText: 'กรอกรหัสนักศึกษา'
                }).then((res) => {
                    if (res.isConfirmed) {
                        window.location.href = loginRedirectUrl;
                    } else {
                        const input = document.getElementById('inlineStudentId');
                        if (input) input.focus();
                    }
                });
                return;
            }
            const isAuthed = Boolean(ACTIVITY_IS_ADMIN || window.currentStudent?.is_authenticated || (PHP_SESSION_STUDENT && PHP_SESSION_STUDENT.id === studentId));
            if (!isAuthed) {
                Swal.fire({
                    icon: 'info',
                    title: 'ต้องเข้าสู่ระบบ Portfolio ก่อน',
                    text: 'เพื่อความปลอดภัยของข้อมูลส่วนบุคคล กรุณาเข้าสู่ระบบ Portfolio ด้วยรหัสผ่านก่อนดาวน์โหลดใบรับรอง PDF',
                    confirmButtonText: 'ไปหน้าเข้าสู่ระบบ Portfolio',
                    showCancelButton: true,
                    cancelButtonText: 'ปิด'
                }).then((res) => {
                    if (res.isConfirmed) {
                        window.location.href = loginRedirectUrl;
                    }
                });
                return;
            }
            const pdfUrl = ACTIVITY_API_URL + '?action=exportTranscriptPDF&student_id=' + encodeURIComponent(studentId);
            if (typeof TranscriptHistoryHelper !== 'undefined') {
                TranscriptHistoryHelper.handleTrigger({
                    event: arguments[0] && arguments[0].preventDefault ? arguments[0] : null,
                    pdfUrl: pdfUrl,
                    historyData: window.currentTranscriptHistory,
                    apiUrl: ACTIVITY_API_URL,
                    studentId: studentId,
                    csrfToken: document.querySelector('meta[name="csrf-token"]')?.content || '',
                    onUpdated: function (newHistory) {
                        window.currentTranscriptHistory = newHistory;
                        renderActivityTranscriptHistoryBox();
                    }
                });
                return;
            }

            window.open(pdfUrl, '_blank', 'noopener,noreferrer');
        }

        let currentEvalActId = null;

        window.openEvaluationModal = async function (id, title) {
            currentEvalActId = id;
            document.getElementById('eval-activity-title').innerText = title;
            document.getElementById('evalForm').reset();

            const modal = document.getElementById('evaluationModal');
            modal.classList.remove('hidden');

            const container = document.getElementById('eval-questions-container');
            container.innerHTML = '<div class="text-center py-10"><i class="ph-bold ph-spinner-gap animate-spin text-3xl text-purple-500 mb-2"></i><p class="text-slate-500">กำลังโหลดแบบประเมิน...</p></div>';

            try {
                const fd = new FormData();
                fd.append('action', 'getActivityQuestions');
                fd.append('activity_id', id);

                const res = await fetch('api/index.php', { method: 'POST', body: fd });
                const result = await res.json();

                if (result.success && result.data) {
                    let html = '';
                    if (result.data.length === 0) {
                        html = '<div class="text-center py-10 text-slate-500">ไม่มีคำถามสำหรับกิจกรรมนี้</div>';
                    } else {
                        const groups = {};
                        result.data.forEach(q => {
                            const cat = q.category || 'ทั่วไป';
                            if (!groups[cat]) groups[cat] = [];
                            groups[cat].push(q);
                        });

                        html += `<div class="space-y-6">`;
                        Object.keys(groups).forEach(cat => {
                            html += `
                        <div class="bg-white rounded-3xl p-4 sm:p-6 border border-slate-100 shadow-sm">
                            <h3 class="text-base sm:text-lg font-medium text-slate-800 mb-4 flex items-center gap-2">
                                <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                                    <i class="ph-fill ph-check-square-offset"></i>
                                </div>
                                <span>${cat}</span>
                            </h3>
                            <div class="grid grid-cols-1 lg:grid-cols-2 gap-3.5 sm:gap-4">
                        `;
                            groups[cat].forEach(q => {
                                html += `
                            <div class="bg-slate-50/50 p-3.5 sm:p-4 md:p-5 rounded-2xl border border-slate-200/80 hover:border-indigo-200 transition-colors flex flex-col justify-between group q-row" data-qid="${q.id}">
                                <p class="text-[13.5px] sm:text-sm md:text-base font-normal text-slate-700 mb-3.5 sm:mb-4 leading-relaxed">${q.question_text}</p>
                                <div class="grid grid-cols-5 gap-1.5 sm:gap-2">
                            `;
                                [5, 4, 3, 2, 1].forEach(v => {
                                    let label = v === 5 ? 'มากสุด' : (v === 4 ? 'มาก' : (v === 3 ? 'ปานกลาง' : (v === 2 ? 'น้อย' : 'น้อยสุด')));
                                    html += `
                                    <label class="relative cursor-pointer block">
                                        <input type="radio" name="ans_${q.id}" value="${v}" class="peer sr-only" required>
                                        <div class="eval-score-btn w-full min-h-[50px] sm:min-h-[56px] py-1.5 px-1 rounded-xl sm:rounded-2xl flex flex-col items-center justify-center text-center">
                                            <span class="eval-score-num font-semibold text-base sm:text-lg leading-tight">${v}</span>
                                            <span class="eval-score-label text-[10px] sm:text-[11px] font-light leading-tight mt-0.5 whitespace-nowrap">${label}</span>
                                        </div>
                                    </label>
                                `;
                                });
                                html += `</div></div>`;
                            });
                            html += `</div></div>`;
                        });
                        html += `</div>`;
                    }
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<div class="text-center py-10 text-red-500">ไม่พบคำถามแบบประเมินสำหรับกิจกรรมนี้</div>';
                }
            } catch (e) {
                container.innerHTML = '<div class="text-center py-10 text-red-500">โหลดข้อมูลล้มเหลว</div>';
            }
        }

        window.closeEvaluationModal = function () {
            document.getElementById('evaluationModal').classList.add('hidden');
            currentEvalActId = null;
        }

        window.submitEvaluation = async function (e) {
            e.preventDefault();
            if (!currentEvalActId || !studentId) return;

            const form = e.target;
            const container = document.getElementById('eval-questions-container');
            const rows = container.querySelectorAll('.q-row');

            if (rows.length === 0) return;

            const answers = [];
            for (let row of rows) {
                const qid = row.getAttribute('data-qid');
                const checked = form.querySelector(`input[name="ans_${qid}"]:checked`);
                if (!checked) {
                    Swal.fire({ icon: 'warning', title: 'กรุณาให้คะแนนให้ครบทุกข้อ' });
                    return;
                }
                answers.push({ question_id: qid, score: parseInt(checked.value) });
            }

            const fd = new FormData();
            fd.append('action', 'submitEvaluation');
            fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
            fd.append('student_id', studentId);
            fd.append('activity_id', currentEvalActId);
            fd.append('answers', JSON.stringify(answers));

            const suggestion = document.getElementById('eval-comment').value;
            fd.append('suggestion', suggestion);

            try {
                const res = await fetch('api/index.php', { method: 'POST', body: fd });
                const result = await res.json();

                if (result.success) {
                    closeEvaluationModal();
                    Swal.fire({ icon: 'success', title: 'ขอบคุณ!', text: 'บันทึกแบบประเมินเรียบร้อยแล้ว', timer: 2000, showConfirmButton: false });
                    loadHistory(); // Reload to show print button
                } else {
                    Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: result.message || 'ไม่สามารถบันทึกได้' });
                }
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: 'ไม่สามารถเชื่อมต่อระบบได้' });
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            try {
                if (restoreStudentSession()) {
                    const urlParams = new URLSearchParams(window.location.search);
                    if (urlParams.get('eval') === '1' && urlParams.get('actId') && urlParams.get('title')) {
                        // Load history then show modal
                        loadHistory().then(() => {
                            openEvaluationModal(urlParams.get('actId'), urlParams.get('title'));
                            // Clean up URL without reloading
                            window.history.replaceState({}, document.title, 'activity');
                        });
                    } else if (urlParams.get('tab') === 'history') {
                        loadHistory();
                    } else {
                        loadHistory();
                    }
                } else {
                    // Not logged in: allow viewing history if they login later
                    loadHistory();
                }
            } catch (e) {
                console.error(e);
                document.getElementById('history-section').innerHTML = `<div class="py-20 text-center text-red-500 font-light">Error Init: ${e.message}</div>`;
            }
        });

        function openCurriculumModal() {
            const modal = document.getElementById('curriculumRulesModal');
            if (modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeCurriculumModal() {
            const modal = document.getElementById('curriculumRulesModal');
            if (modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = 'auto';
            }
        }
    </script>

    <!-- Curriculum Rules Modal -->
    <div id="curriculumRulesModal"
        class="fixed inset-0 bg-slate-950/75 z-50 hidden flex items-center justify-center p-4">
        <div
            class="lp-surface rounded-2xl shadow-2xl w-full max-w-4xl max-h-[88vh] overflow-hidden flex flex-col fade-in">
            <!-- Modal Header -->
            <div class="p-5 sm:p-6 bg-slate-900 dark:bg-[#111114] border-b border-slate-800 text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <div
                        class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center text-lg">
                        <i class="ph-bold ph-book-open"></i>
                    </div>
                    <div>
                        <h3 class="text-lg sm:text-xl font-bold">ข้อกำหนดและเกณฑ์กิจกรรมทั้งหมด</h3>
                        <p class="text-xs sm:text-sm text-slate-400">คุณสมบัติผู้มีสิทธิเข้ารับการฝึกประสบการณ์วิชาชีพ
                            คณะเทคโนโลยีดิจิทัล</p>
                    </div>
                </div>
                <button type="button" onclick="closeCurriculumModal()"
                    class="w-9 h-9 bg-slate-800 hover:bg-slate-700 text-white rounded-lg flex items-center justify-center transition-colors cursor-pointer"><i
                        class="ph-bold ph-x text-base"></i></button>
            </div>

            <!-- Modal Content (Scrollable) -->
            <div class="p-5 sm:p-7 overflow-y-auto space-y-6 lp-text-body">
                <?php
                // ฟังก์ชันแก้สระ/วรรณยุกต์ภาษาไทยตกหล่นจากการคัดลอก PDF
                if (!function_exists('cleanThaiActivityText')) {
                    function cleanThaiActivityText($str) {
                        $corruptions = [
                            'กจกรรม'         => 'กิจกรรม',
                            'เสรมสราง'       => 'เสริมสร้าง',
                            'ทกษะ'           => 'ทักษะ',
                            'การทางาน'       => 'การทำงาน',
                            'และการเซชวดเน'  => 'และการใช้ชีวิตใน',
                            'เซชวดเน'        => 'ใช้ชีวิตใน',
                            'ปญหา'           => 'ปัญหา',
                            'จตอาสา'         => 'จิตอาสา',
                            'บคลิกภาพ'       => 'บุคลิกภาพ',
                            'อตลักษณ'        => 'อัตลักษณ์'
                        ];
                        return str_replace(array_keys($corruptions), array_values($corruptions), (string)$str);
                    }
                }

                // ดึงเกณฑ์จากฐานข้อมูล
                $stmtReq = $pdo->query("SELECT * FROM activity_requirements ORDER BY program_type ASC");
                $allReqs = $stmtReq->fetchAll(PDO::FETCH_ASSOC);

                $colors = [
                    '1' => ['bg' => 'bg-indigo-600', 'name' => 'ชั้นปีที่ 1', 'desc' => 'หลักสูตร 4 ปี'],
                    '2' => ['bg' => 'bg-emerald-600', 'name' => 'ชั้นปีที่ 2', 'desc' => 'หลักสูตร 4 ปี'],
                    '3' => ['bg' => 'bg-purple-600', 'name' => 'ชั้นปีที่ 3', 'desc' => 'หลักสูตร 4 ปี'],
                    'transfer' => ['bg' => 'bg-amber-600', 'name' => 'เทียบโอน', 'desc' => 'หลักสูตรเทียบโอน']
                ];

                foreach ($allReqs as $req):
                    $pType = $req['program_type'];
                    $color = $colors[$pType] ?? ['bg' => 'bg-slate-600', 'name' => 'เกณฑ์: ' . $pType, 'desc' => ''];
                    
                    $mandatoryList = json_decode($req['mandatory_list'], true) ?: [];
                    $electiveList = json_decode($req['elective_list'], true) ?: [];
                ?>
                <div class="space-y-3.5">
                    <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800 pb-2">
                        <span class="px-2.5 py-1 <?= $color['bg'] ?> text-white rounded-md font-semibold text-xs sm:text-sm"><?= htmlspecialchars($color['name']) ?></span>
                        <span class="text-xs sm:text-sm font-medium lp-text-muted"><?= htmlspecialchars($color['desc']) ?></span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Mandatory -->
                        <div class="bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/60 p-4 rounded-xl">
                            <h5 class="font-semibold text-rose-700 dark:text-rose-300 text-sm mb-3 flex items-center gap-1.5">
                                <i class="ph-fill ph-push-pin"></i> หมวดกิจกรรมบังคับ ขั้นต่ำ <?= $req['mandatory_count'] ?> กิจกรรม
                            </h5>
                            <?php if (empty($mandatoryList)): ?>
                                <p class="text-xs lp-text-muted">ไม่มีกิจกรรมบังคับเฉพาะเจาะจง</p>
                            <?php else: ?>
                                <ul class="text-xs space-y-2 lp-text-body list-decimal pl-7 sm:pl-8 max-h-60 overflow-y-auto pr-2" style="scrollbar-width: thin;">
                                    <?php foreach ($mandatoryList as $item): ?>
                                        <li class="pl-1 leading-relaxed"><?= htmlspecialchars(cleanThaiActivityText($item)) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Elective -->
                        <div class="bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900/60 p-4 rounded-xl">
                            <h5 class="font-semibold text-indigo-700 dark:text-indigo-300 text-sm mb-3 flex items-center gap-1.5">
                                <i class="ph-fill ph-star"></i> หมวดกิจกรรมเลือก ขั้นต่ำ <?= $req['elective_count'] ?> กิจกรรม
                            </h5>
                            <?php if (empty($electiveList)): ?>
                                <p class="text-xs lp-text-muted">เลือกกิจกรรมใดก็ได้ที่ไม่ซ้ำกับกิจกรรมบังคับ</p>
                            <?php else: ?>
                                <ul class="text-xs space-y-2 lp-text-body list-decimal pl-7 sm:pl-8 max-h-60 overflow-y-auto pr-2" style="scrollbar-width: thin;">
                                    <?php foreach ($electiveList as $item): ?>
                                        <li class="pl-1 leading-relaxed"><?= htmlspecialchars(cleanThaiActivityText($item)) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

            
        </div>
    </div>

    <!-- Evaluation Modal -->
    <div id="evaluationModal"
        class="fixed inset-0 bg-slate-950/75 z-50 hidden flex items-center justify-center p-2.5 sm:p-4 md:p-6">
        <div class="lp-surface rounded-2xl shadow-2xl w-full max-w-[95vw] sm:max-w-2xl md:max-w-3xl lg:max-w-4xl xl:max-w-5xl 2xl:max-w-6xl max-h-[92vh] overflow-y-auto fade-in">
            <div class="p-4 sm:p-6 md:p-8">
                <div class="flex justify-between items-center mb-6 pb-4 border-b border-slate-200 dark:border-slate-800">
                    <div>
                        <h3 class="text-xl sm:text-2xl font-bold lp-text-title">แบบประเมินความพึงพอใจ</h3>
                        <p class="text-sm lp-text-muted mt-0.5" id="eval-activity-title">ชื่อกิจกรรม</p>
                    </div>
                    <button type="button" onclick="closeEvaluationModal()"
                        class="w-9 h-9 lp-btn-secondary rounded-lg flex items-center justify-center transition-colors cursor-pointer"><i
                            class="ph-bold ph-x"></i></button>
                </div>

                <form id="evalForm" onsubmit="submitEvaluation(event)" class="space-y-6">
                    <div class="lp-badge-indigo p-3.5 rounded-xl text-xs sm:text-sm mb-6">
                        กรุณาให้คะแนน 5 = มากที่สุด, 4 = มาก, 3 = ปานกลาง, 2 = น้อย, 1 = น้อยที่สุด
                    </div>

                    <div id="eval-questions-container">
                        <!-- Questions will be loaded dynamically here -->
                    </div>

                    <div>
                        <p class="font-semibold lp-text-body mb-2 text-sm">ข้อเสนอแนะเพิ่มเติม (ถ้ามี)</p>
                        <textarea id="eval-comment" rows="3"
                            class="lp-input w-full rounded-xl p-3.5 transition-all"></textarea>
                    </div>

                    <button type="submit"
                        class="lp-btn-primary w-full py-3.5 text-base sm:text-lg rounded-xl flex items-center justify-center gap-2 group cursor-pointer">
                        <i
                            class="ph-bold ph-paper-plane-tilt text-xl transform group-hover:translate-x-1 transition-transform"></i>
                        <span>ส่งแบบประเมินกิจกรรม</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="assets/js/avatarGenerator.js?v=<?= time() ?>"></script>
    <?php include 'includes/footer.php'; ?>
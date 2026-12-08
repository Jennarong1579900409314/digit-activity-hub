<?php
/**
 * admin/views/graduate_survey_admin.php
 * วิวหน้าแดชบอร์ดและจัดการข้อมูลภาวะการมีงานทำของบัณฑิต
 * คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
 */
?>
<!DOCTYPE html>
<html lang="th" class="h-full bg-slate-100">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '') ?>">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400&family=Mitr:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Prompt', 'sans-serif'],
                        display: ['Mitr', 'sans-serif']
                    },
                    screens: {
                        'xs': '475px',
                        '3xl': '1920px',
                        '4xl': '2400px'
                    }
                }
            }
        }
    </script>
</head>
<body class="min-h-full flex flex-col font-sans text-slate-800 antialiased bg-slate-50/60">

    <!-- Top Admin Header -->
    <header class="bg-white border-b border-slate-200 sticky top-0 z-30 shadow-sm backdrop-blur bg-white/95">
        <div class="max-w-[1720px] 2xl:max-w-[1920px] 3xl:max-w-[2400px] mx-auto px-3.5 sm:px-6 lg:px-8 2xl:px-12 h-16 sm:h-20 flex items-center justify-between transition-all">
            <div class="flex items-center gap-2.5 sm:gap-4 min-w-0">
                <a href="../dashboard.php" class="p-2 -ml-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-xl transition-colors shrink-0" title="กลับสู่แดชบอร์ด">
                    <i class="ph-bold ph-arrow-left text-xl"></i>
                </a>
                <div class="h-6 w-px bg-slate-200 shrink-0"></div>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base lg:text-lg 2xl:text-xl font-display font-bold text-slate-900 leading-tight flex items-center flex-wrap gap-1.5 sm:gap-2">
                        <span class="truncate">ติดตามภาวะการมีงานทำของบัณฑิต</span>
                        <span class="text-[10px] sm:text-[11px] font-sans font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 shrink-0">AUN-QA Criteria 3 & 4</span>
                    </h1>
                    <p class="text-[11px] sm:text-xs text-slate-500 truncate hidden xs:block">Graduate Employment & Career Status Tracking</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
                <a href="../../graduate_survey.php" target="_blank" rel="noopener noreferrer"
                   class="px-2.5 sm:px-3.5 py-1.5 sm:py-2 bg-orange-600 hover:bg-orange-500 text-white rounded-xl text-xs font-semibold flex items-center gap-1.5 transition-all shadow-sm shadow-orange-600/20 active:scale-95" title="เปิดหน้าแบบสำรวจ">
                    <i class="ph-bold ph-arrow-square-out text-base"></i>
                    <span class="hidden md:inline">เปิดฟอร์มขึ้นทะเบียน & สำรวจ</span>
                    <span class="inline md:hidden text-[11px]">เปิดฟอร์ม</span>
                </a>
                <button type="button" onclick="copySurveyLink()"
                        class="px-2.5 sm:px-3.5 py-1.5 sm:py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition-all active:scale-95" title="คัดลอกลิงก์ฟอร์ม">
                    <i class="ph-bold ph-copy text-base"></i>
                    <span class="hidden sm:inline">คัดลอกลิงก์</span>
                </button>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-1 max-w-[1720px] 2xl:max-w-[1920px] 3xl:max-w-[2400px] w-full mx-auto px-3.5 sm:px-6 lg:px-8 2xl:px-12 py-5 sm:py-8 space-y-6 sm:space-y-8 transition-all">

        <!-- Top KPI Cards -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6 2xl:gap-8">
            <!-- Total Responses -->
            <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 p-4 sm:p-5 2xl:p-6 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">ผู้ตอบแบบสำรวจทั้งหมด</span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
                        <i class="ph-bold ph-users text-lg sm:text-xl 2xl:text-2xl"></i>
                    </div>
                </div>
                <div class="mt-2.5 sm:mt-3 flex items-baseline gap-1.5 sm:gap-2">
                    <span class="text-2xl sm:text-3xl 2xl:text-4xl font-display font-bold text-slate-900" id="statTotal"><?= number_format($totalSurveys) ?></span>
                    <span class="text-xs 2xl:text-sm text-slate-500 font-medium">คน</span>
                </div>
                <div class="mt-2 text-[11px] sm:text-xs text-slate-500 flex items-center gap-1 truncate">
                    <i class="ph-bold ph-database text-slate-400 shrink-0"></i>
                    <span class="truncate">ข้อมูลสะสมทุกปีการศึกษา</span>
                </div>
            </div>

            <!-- Employed Rate -->
            <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 p-4 sm:p-5 2xl:p-6 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">อัตราการมีงานทำ</span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                        <i class="ph-bold ph-briefcase text-lg sm:text-xl 2xl:text-2xl"></i>
                    </div>
                </div>
                <div class="mt-2.5 sm:mt-3 flex items-baseline gap-1.5 sm:gap-2">
                    <span class="text-2xl sm:text-3xl 2xl:text-4xl font-display font-bold text-emerald-600" id="statEmployedPct"><?= $employedPct ?>%</span>
                    <span class="text-xs 2xl:text-sm text-slate-500 font-medium truncate">(<span id="statEmployedCount"><?= number_format($employedCount) ?></span> คน)</span>
                </div>
                <div class="mt-2 text-[11px] sm:text-xs text-slate-500 flex items-center gap-1 truncate">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                    <span class="truncate">ว่างงาน <span id="statUnemployedCount"><?= $unemployedCount ?></span> | ศึกษาต่อ <span id="statStudyingCount"><?= $studyingCount ?></span></span>
                </div>
            </div>

            <!-- Direct Relevance -->
            <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 p-4 sm:p-5 2xl:p-6 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">ทำงานตรงสายวิชา</span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                        <i class="ph-bold ph-crosshair text-lg sm:text-xl 2xl:text-2xl"></i>
                    </div>
                </div>
                <div class="mt-2.5 sm:mt-3 flex items-baseline gap-1.5 sm:gap-2">
                    <span class="text-2xl sm:text-3xl 2xl:text-4xl font-display font-bold text-indigo-600" id="statDirectPct"><?= $directPct ?>%</span>
                    <span class="text-xs 2xl:text-sm text-slate-500 font-medium truncate">(<span id="statDirectCount"><?= number_format($directCount) ?></span> คน)</span>
                </div>
                <div class="mt-2 text-[11px] sm:text-xs text-slate-500 flex items-center gap-1 truncate">
                    <i class="ph-bold ph-trend-up text-indigo-500 shrink-0"></i>
                    <span class="truncate">คิดจากผู้มีงานทำทั้งหมด</span>
                </div>
            </div>

            <!-- Competency Mean -->
            <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 p-4 sm:p-5 2xl:p-6 shadow-sm hover:shadow-md transition-shadow">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] sm:text-xs font-semibold text-slate-500 uppercase tracking-wider">คะแนนประเมินตนเอง</span>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <i class="ph-bold ph-star text-lg sm:text-xl 2xl:text-2xl"></i>
                    </div>
                </div>
                <div class="mt-2.5 sm:mt-3 flex items-baseline gap-1.5 sm:gap-2">
                    <span class="text-2xl sm:text-3xl 2xl:text-4xl font-display font-bold text-amber-600" id="statOverallMean"><?= $overallMean ?></span>
                    <span class="text-xs 2xl:text-sm text-slate-500 font-medium">/ 4.00</span>
                </div>
                <div class="mt-2 text-[11px] sm:text-xs text-slate-500 flex items-center gap-1 truncate">
                    <i class="ph-bold ph-check-circle text-amber-500 shrink-0"></i>
                    <span class="truncate">ระดับ: <strong class="text-slate-700 font-medium" id="statQualityLabel">มาก</strong></span>
                </div>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 p-4 sm:p-5 2xl:p-6 shadow-sm flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3.5 sm:gap-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 lg:flex items-center gap-2.5 sm:gap-3 w-full lg:w-auto">
                <!-- ปีการศึกษา -->
                <div class="w-full lg:w-auto">
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">ปีที่สำเร็จการศึกษา:</label>
                    <select id="filterYear" onchange="loadAllData()" class="w-full sm:w-auto lg:w-40 px-3 py-2 text-xs 2xl:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500 bg-white">
                        <option value="">ทั้งหมดทุกปี</option>
                        <?php foreach ($availableYears as $yr): ?>
                            <option value="<?= htmlspecialchars($yr) ?>">ปี พ.ศ. <?= htmlspecialchars($yr) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- สาขาวิชา -->
                <div class="w-full lg:w-auto">
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">สาขาวิชา:</label>
                    <select id="filterMajor" onchange="loadAllData()" class="w-full sm:w-auto lg:w-56 px-3 py-2 text-xs 2xl:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500 bg-white truncate">
                        <option value="">ทั้งหมดทุกสาขาวิชา</option>
                        <?php foreach ($availableMajors as $mj): ?>
                            <option value="<?= htmlspecialchars($mj) ?>"><?= htmlspecialchars($mj) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- ภาวะการมีงานทำ -->
                <div class="w-full lg:w-auto">
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">สถานะการทำงาน:</label>
                    <select id="filterStatus" onchange="loadSurveysList(1)" class="w-full sm:w-auto lg:w-44 px-3 py-2 text-xs 2xl:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500 bg-white">
                        <option value="">ทั้งหมด</option>
                        <option value="employed">มีงานทำแล้ว</option>
                        <option value="unemployed_searching">กำลังหางานทำ</option>
                        <option value="studying">กำลังศึกษาต่อ</option>
                    </select>
                </div>
            </div>

            <!-- Search & Refresh -->
            <div class="flex items-center gap-2 w-full lg:w-auto justify-end">
                <div class="relative w-full sm:w-64 lg:w-72 2xl:w-80">
                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-sm"></i>
                    <input type="text" id="filterSearch" placeholder="ค้นหาชื่อ, รหัสนักศึกษา, ที่ทำงาน..."
                           onkeyup="if(event.key==='Enter') loadSurveysList(1)"
                           class="w-full pl-9 pr-3 py-2 text-xs 2xl:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                <button type="button" onclick="loadAllData()" class="p-2 sm:p-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition-colors shrink-0 active:scale-95" title="รีเฟรชข้อมูล">
                    <i class="ph-bold ph-arrow-clockwise text-base sm:text-lg"></i>
                </button>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6 2xl:gap-8">
            <!-- Chart 1: สัดส่วนภาวะการมีงานทำ -->
            <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 p-4 sm:p-5 2xl:p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xs sm:text-sm 2xl:text-base font-bold text-slate-900 flex items-center gap-2">
                        <i class="ph-bold ph-chart-pie text-orange-600 text-base sm:text-lg 2xl:text-xl"></i>
                        <span>สัดส่วนภาวะการมีงานทำของบัณฑิต</span>
                    </h3>
                </div>
                <div class="h-56 sm:h-64 2xl:h-72 3xl:h-80 flex items-center justify-center">
                    <canvas id="employmentPieChart"></canvas>
                </div>
            </div>

            <!-- Chart 2: คะแนนเฉลี่ย 6 ด้านคุณลักษณะบัณฑิต (Radar / Bar) -->
            <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 p-4 sm:p-5 2xl:p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xs sm:text-sm 2xl:text-base font-bold text-slate-900 flex items-center gap-2">
                        <i class="ph-bold ph-chart-bar text-indigo-600 text-base sm:text-lg 2xl:text-xl"></i>
                        <span>คะแนนประเมินตนเองเฉลี่ย 6 ด้าน (เต็ม 4.00)</span>
                    </h3>
                </div>
                <div class="h-56 sm:h-64 2xl:h-72 3xl:h-80 flex items-center justify-center">
                    <canvas id="competencyBarChart"></canvas>
                </div>
            </div>

            <!-- Chart 3: สัดส่วนประเภทสถานที่ทำงาน -->
            <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 p-4 sm:p-5 2xl:p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xs sm:text-sm 2xl:text-base font-bold text-slate-900 flex items-center gap-2">
                        <i class="ph-bold ph-buildings text-emerald-600 text-base sm:text-lg 2xl:text-xl"></i>
                        <span>ประเภทหน่วยงานที่ทำงาน</span>
                    </h3>
                </div>
                <div class="h-56 sm:h-64 2xl:h-72 3xl:h-80 flex items-center justify-center">
                    <canvas id="workplacePieChart"></canvas>
                </div>
            </div>

            <!-- Chart 4: สัดส่วนช่วงรายได้ต่อเดือน -->
            <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 p-4 sm:p-5 2xl:p-6 shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-xs sm:text-sm 2xl:text-base font-bold text-slate-900 flex items-center gap-2">
                        <i class="ph-bold ph-currency-circle-dollar text-amber-600 text-base sm:text-lg 2xl:text-xl"></i>
                        <span>สัดส่วนช่วงรายได้เฉลี่ยต่อเดือน</span>
                    </h3>
                </div>
                <div class="h-56 sm:h-64 2xl:h-72 3xl:h-80 flex items-center justify-center">
                    <canvas id="salaryBarChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Data Table Card -->
        <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="p-4 sm:p-5 2xl:p-6 border-b border-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 bg-slate-50/50">
                <div>
                    <h2 class="text-xs sm:text-sm 2xl:text-base font-bold text-slate-900 flex items-center gap-2">
                        <i class="ph-bold ph-list-dashes text-orange-600 text-base sm:text-lg"></i>
                        <span>รายการตอบแบบสอบถามรายบุคคล</span>
                    </h2>
                    <p class="text-[11px] sm:text-xs text-slate-500">แสดงผลข้อมูลบัณฑิตที่ตอบแบบสอบถามตามตัวกรอง</p>
                </div>
                <span class="text-xs 2xl:text-sm text-slate-500 font-medium px-2.5 py-1 bg-white border border-slate-200 rounded-lg shadow-xs" id="tableRecordCount">กำลังโหลดข้อมูล...</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs 2xl:text-sm min-w-[980px] 2xl:min-w-full">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-slate-500 font-semibold uppercase tracking-wider text-[11px] 2xl:text-xs">
                            <th class="py-3 px-4 2xl:py-4">#</th>
                            <th class="py-3 px-4 2xl:py-4">วันที่บันทึก</th>
                            <th class="py-3 px-4 2xl:py-4">ชื่อ - นามสกุล</th>
                            <th class="py-3 px-4 2xl:py-4">สาขาวิชา / ปีที่จบ</th>
                            <th class="py-3 px-4 2xl:py-4">สถานะการทำงาน</th>
                            <th class="py-3 px-4 2xl:py-4">ตำแหน่ง / ที่ทำงาน</th>
                            <th class="py-3 px-4 2xl:py-4">รายได้</th>
                            <th class="py-3 px-4 2xl:py-4">ความตรงสาย</th>
                            <th class="py-3 px-4 2xl:py-4 text-center">คะแนนเฉลี่ย</th>
                            <th class="py-3 px-4 2xl:py-4 text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody id="surveysTableBody" class="divide-y divide-slate-200 text-slate-700">
                        <tr>
                            <td colspan="10" class="py-8 text-center text-slate-400">
                                <i class="ph-bold ph-spinner animate-spin text-2xl mb-1"></i>
                                <div>กำลังโหลดข้อมูล...</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination Bar -->
            <div class="p-3.5 sm:p-4 2xl:p-5 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs 2xl:text-sm text-slate-500" id="paginationBar">
                <span id="pageInfo">หน้า 1 จาก 1</span>
                <div class="flex items-center flex-wrap gap-1.5" id="pageButtons">
                    <!-- Buttons will be populated via JS -->
                </div>
            </div>
        </div>

    </main>

    <!-- Modal: View Survey Detail -->
    <div id="surveyDetailModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3.5 sm:p-4">
        <div class="bg-white rounded-2xl sm:rounded-3xl max-w-3xl 2xl:max-w-4xl w-full shadow-2xl overflow-hidden border border-slate-200 my-4 sm:my-8 transition-all">
            <div class="bg-slate-900 text-white px-4 sm:px-6 py-3.5 sm:py-4 flex items-center justify-between">
                <div class="flex items-center gap-2.5 min-w-0">
                    <i class="ph-bold ph-user-circle text-2xl text-orange-400 shrink-0"></i>
                    <div class="min-w-0">
                        <h3 class="font-display font-semibold text-sm sm:text-base truncate" id="modalStudentName">ข้อมูลแบบสอบถามบัณฑิต</h3>
                        <p class="text-[11px] sm:text-xs text-slate-400 truncate" id="modalStudentSub">รหัสอ้างอิง: -</p>
                    </div>
                </div>
                <button type="button" onclick="closeDetailModal()" class="text-slate-400 hover:text-white p-1 rounded-lg transition-colors shrink-0">
                    <i class="ph-bold ph-x text-xl"></i>
                </button>
            </div>

            <div class="p-4 sm:p-6 max-h-[75vh] overflow-y-auto space-y-4 sm:space-y-6 text-xs 2xl:text-sm" id="modalBody">
                <div class="py-8 text-center text-slate-400">
                    <i class="ph-bold ph-spinner animate-spin text-2xl mb-1"></i>
                    <div>กำลังโหลดรายละเอียด...</div>
                </div>
            </div>

            <div class="bg-slate-50 px-4 sm:px-6 py-3 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-2.5">
                <span class="text-[11px] sm:text-xs text-slate-400">ระบบติดตามภาวะการมีงานทำของบัณฑิต DIGIT</span>
                <button type="button" onclick="closeDetailModal()" class="w-full sm:w-auto px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white rounded-xl font-medium text-xs transition-colors">
                    ปิดหน้าต่าง
                </button>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        let pieChartInst = null;
        let barChartInst = null;
        let workplaceChartInst = null;
        let salaryChartInst = null;
        let currentPage = 1;

        document.addEventListener('DOMContentLoaded', () => {
            loadAllData();
        });

        function loadAllData() {
            loadStats();
            loadSurveysList(1);
        }

        function copySurveyLink() {
            const url = window.location.origin + window.location.pathname.replace(/\/admin\/alumni\/graduate_survey(\.php)?\/?$/, '/graduate_survey.php');
            navigator.clipboard.writeText(url).then(() => {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'คัดลอกลิงก์แบบสอบถามแล้ว',
                    showConfirmButton: false,
                    timer: 2000
                });
            });
        }

        // 1. Load Stats and Render Charts
        async function loadStats() {
            const yr = document.getElementById('filterYear').value;
            const mj = document.getElementById('filterMajor').value;

            try {
                const res = await fetch(`../../api/index.php?action=adminGetGraduateSurveyStats&year=${encodeURIComponent(yr)}&major=${encodeURIComponent(mj)}`);
                const json = await res.json();

                if (json.success) {
                    // Update KPI Cards
                    document.getElementById('statTotal').textContent = Number(json.total).toLocaleString();
                    document.getElementById('statEmployedPct').textContent = json.employed_pct + '%';
                    document.getElementById('statEmployedCount').textContent = Number(json.employed_count).toLocaleString();
                    document.getElementById('statUnemployedCount').textContent = json.unemployed_count;
                    document.getElementById('statStudyingCount').textContent = json.studying_count;
                    document.getElementById('statDirectPct').textContent = json.direct_pct + '%';
                    document.getElementById('statDirectCount').textContent = Number(json.direct_count).toLocaleString();
                    document.getElementById('statOverallMean').textContent = json.scores.overall;

                    const qualityLabel = json.scores.overall >= 3.51 ? 'มากที่สุด' : (json.scores.overall >= 2.51 ? 'มาก' : (json.scores.overall >= 1.51 ? 'น้อย' : 'น้อยที่สุด'));
                    document.getElementById('statQualityLabel').textContent = qualityLabel;

                    // Render Charts
                    renderEmploymentPie(json);
                    renderCompetencyBar(json.scores);
                    renderWorkplaceChart(json.workplace_types);
                    renderSalaryChart(json.salary_ranges);
                }
            } catch (err) {
                console.error(err);
            }
        }

        // Chart 1: Employment Pie
        function renderEmploymentPie(data) {
            const ctx = document.getElementById('employmentPieChart').getContext('2d');
            if (pieChartInst) pieChartInst.destroy();

            pieChartInst = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: ['มีงานทำแล้ว', 'กำลังหางานทำ', 'กำลังศึกษาต่อ'],
                    datasets: [{
                        data: [data.employed_count, data.unemployed_count, data.studying_count],
                        backgroundColor: ['#10b981', '#f97316', '#6366f1'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { font: { family: 'Prompt', size: 11 } } }
                    }
                }
            });
        }

        // Chart 2: Competency Bar
        function renderCompetencyBar(scores) {
            const ctx = document.getElementById('competencyBarChart').getContext('2d');
            if (barChartInst) barChartInst.destroy();

            barChartInst = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['คุณธรรมจริยธรรม', 'ความรู้', 'ทักษะทางปัญญา', 'ความสัมพันธ์/รับผิดชอบ', 'IT & การสื่อสาร', 'ด้านอื่นๆ'],
                    datasets: [{
                        label: 'คะแนนเฉลี่ย (เต็ม 4.00)',
                        data: [scores.ethics, scores.knowledge, scores.intellectual, scores.interpersonal, scores.it_numerical, scores.others],
                        backgroundColor: ['#f97316', '#3b82f6', '#10b981', '#8b5cf6', '#ec4899', '#64748b'],
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { min: 0, max: 4, ticks: { stepSize: 1, font: { family: 'Prompt' } } },
                        x: { ticks: { font: { family: 'Prompt', size: 10 } } }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }

        // Chart 3: Workplace Pie
        function renderWorkplaceChart(wpData) {
            const ctx = document.getElementById('workplacePieChart').getContext('2d');
            if (workplaceChartInst) workplaceChartInst.destroy();

            const labelsMap = {
                'gov_state': 'รัฐบาล / รัฐวิสาหกิจ',
                'private': 'บริษัทเอกชน',
                'freelance_business': 'กิจการส่วนตัว / อาชีพอิสระ'
            };
            const labels = [];
            const values = [];
            for (let k in wpData) {
                labels.push(labelsMap[k] || k);
                values.push(wpData[k]);
            }

            workplaceChartInst = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels.length ? labels : ['ไม่มีข้อมูล'],
                    datasets: [{
                        data: values.length ? values : [1],
                        backgroundColor: ['#0284c7', '#10b981', '#f59e0b'],
                        borderWidth: 2,
                        borderColor: '#ffffff'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom', labels: { font: { family: 'Prompt', size: 11 } } }
                    }
                }
            });
        }

        // Chart 4: Salary Bar
        function renderSalaryChart(salData) {
            const ctx = document.getElementById('salaryBarChart').getContext('2d');
            if (salaryChartInst) salaryChartInst.destroy();

            const defaultKeys = ['น้อยกว่า 10,000 บาท', '10,000 - 15,000 บาท', '15,000 - 20,000 บาท', 'มากกว่า 20,000 บาท'];
            const values = defaultKeys.map(k => salData[k] || 0);

            salaryChartInst = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: defaultKeys,
                    datasets: [{
                        label: 'จำนวนคน',
                        data: values,
                        backgroundColor: '#f59e0b',
                        borderRadius: 8
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: { ticks: { precision: 0, font: { family: 'Prompt' } } },
                        x: { ticks: { font: { family: 'Prompt', size: 10 } } }
                    },
                    plugins: {
                        legend: { display: false }
                    }
                }
            });
        }

        // 2. Load Table List
        async function loadSurveysList(page = 1) {
            currentPage = page;
            const yr = document.getElementById('filterYear').value;
            const mj = document.getElementById('filterMajor').value;
            const st = document.getElementById('filterStatus').value;
            const sc = document.getElementById('filterSearch').value;
            const tbody = document.getElementById('surveysTableBody');

            tbody.innerHTML = `<tr><td colspan="10" class="py-8 text-center text-slate-400"><i class="ph-bold ph-spinner animate-spin text-2xl mb-1"></i><div>กำลังโหลดข้อมูล...</div></td></tr>`;

            try {
                const res = await fetch(`../../api/index.php?action=adminGetGraduateSurveys&year=${encodeURIComponent(yr)}&major=${encodeURIComponent(mj)}&status=${encodeURIComponent(st)}&search=${encodeURIComponent(sc)}&page=${page}&limit=15`);
                const json = await res.json();

                if (json.success) {
                    document.getElementById('tableRecordCount').textContent = `ทั้งหมด ${json.total} รายการ (หน้า ${json.page}/${json.total_pages || 1})`;
                    document.getElementById('pageInfo').textContent = `หน้า ${json.page} จาก ${json.total_pages || 1}`;

                    if (!json.data || json.data.length === 0) {
                        tbody.innerHTML = `<tr><td colspan="10" class="py-8 text-center text-slate-400"><i class="ph-bold ph-folder-open text-2xl mb-1"></i><div>ไม่พบข้อมูลตามเงื่อนไขที่เลือก</div></td></tr>`;
                        return;
                    }

                    let html = '';
                    json.data.forEach((r, idx) => {
                        const rowNum = (page - 1) * 15 + idx + 1;
                        let statusBadge = '';
                        if (r.employment_status === 'employed') {
                            statusBadge = '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-semibold text-[10px]">มีงานทำ</span>';
                        } else if (r.employment_status === 'studying') {
                            statusBadge = '<span class="px-2 py-0.5 rounded-full bg-indigo-100 text-indigo-800 font-semibold text-[10px]">ศึกษาต่อ</span>';
                        } else {
                            statusBadge = '<span class="px-2 py-0.5 rounded-full bg-orange-100 text-orange-800 font-semibold text-[10px]">กำลังหางาน</span>';
                        }

                        let relevanceBadge = '-';
                        if (r.employment_status === 'employed') {
                            relevanceBadge = r.job_relevance === 'direct' 
                                ? '<span class="text-emerald-600 font-bold">ตรงสาย</span>' 
                                : '<span class="text-slate-400">ไม่ตรงสาย</span>';
                        }

                        html += `
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 2xl:py-4 2xl:px-5 font-mono text-slate-400">${rowNum}</td>
                                <td class="py-3 px-4 2xl:py-4 2xl:px-5 text-slate-500 whitespace-nowrap">${r.created_at ? r.created_at.substring(0, 10) : '-'}</td>
                                <td class="py-3 px-4 2xl:py-4 2xl:px-5 font-medium text-slate-900 whitespace-nowrap">
                                    <div class="font-semibold">${r.prefix || ''}${r.first_name} ${r.last_name}</div>
                                    <div class="text-[11px] 2xl:text-xs text-slate-400 font-mono">${r.student_id || '-'}</div>
                                </td>
                                <td class="py-3 px-4 2xl:py-4 2xl:px-5 whitespace-nowrap">
                                    <div class="text-slate-800 font-medium">${r.major}</div>
                                    <div class="text-[11px] 2xl:text-xs text-slate-400">ปี พ.ศ. ${r.graduation_year || '-'} (${r.degree})</div>
                                </td>
                                <td class="py-3 px-4 2xl:py-4 2xl:px-5 whitespace-nowrap">${statusBadge}</td>
                                <td class="py-3 px-4 2xl:py-4 2xl:px-5">
                                    <div class="text-slate-900 font-medium truncate max-w-xs 2xl:max-w-sm">${r.job_position || '-'}</div>
                                    <div class="text-[11px] 2xl:text-xs text-slate-500 truncate max-w-xs 2xl:max-w-sm">${r.workplace_name || '-'}</div>
                                </td>
                                <td class="py-3 px-4 2xl:py-4 2xl:px-5 whitespace-nowrap text-slate-600">${r.salary_range || '-'}</td>
                                <td class="py-3 px-4 2xl:py-4 2xl:px-5 whitespace-nowrap">${relevanceBadge}</td>
                                <td class="py-3 px-4 2xl:py-4 2xl:px-5 text-center whitespace-nowrap font-bold text-slate-900">${r.overall_score || '-'}</td>
                                <td class="py-3 px-4 2xl:py-4 2xl:px-5 text-center whitespace-nowrap">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <button type="button" onclick="viewSurveyDetail(${r.id})" class="p-1.5 2xl:p-2 bg-slate-100 hover:bg-orange-50 hover:text-orange-600 rounded-lg text-slate-600 transition-colors" title="ดูรายละเอียด">
                                            <i class="ph-bold ph-eye text-base 2xl:text-lg"></i>
                                        </button>
                                        <button type="button" onclick="deleteSurvey(${r.id})" class="p-1.5 2xl:p-2 bg-slate-100 hover:bg-rose-50 hover:text-rose-600 rounded-lg text-slate-400 transition-colors" title="ลบข้อมูล">
                                            <i class="ph-bold ph-trash text-base 2xl:text-lg"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;
                    });
                    tbody.innerHTML = html;

                    // Pagination buttons
                    let pBtns = '';
                    if (json.total_pages > 1) {
                        for (let i = 1; i <= json.total_pages; i++) {
                            const active = i === json.page ? 'bg-orange-600 text-white font-bold' : 'bg-slate-100 text-slate-700 hover:bg-slate-200';
                            pBtns += `<button type="button" onclick="loadSurveysList(${i})" class="w-7 h-7 rounded-lg text-xs flex items-center justify-center transition-colors ${active}">${i}</button>`;
                        }
                    }
                    document.getElementById('pageButtons').innerHTML = pBtns;
                }
            } catch (err) {
                console.error(err);
                tbody.innerHTML = `<tr><td colspan="10" class="py-8 text-center text-rose-500">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>`;
            }
        }

        // 3. View Detail Modal
        async function viewSurveyDetail(id) {
            const modal = document.getElementById('surveyDetailModal');
            const body = document.getElementById('modalBody');
            modal.classList.remove('hidden');
            body.innerHTML = `<div class="py-8 text-center text-slate-400"><i class="ph-bold ph-spinner animate-spin text-2xl mb-1"></i><div>กำลังโหลดรายละเอียด...</div></div>`;

            try {
                const res = await fetch(`../../api/index.php?action=adminGetGraduateSurveyDetail&id=${id}`);
                const json = await res.json();

                if (json.success && json.data) {
                    const d = json.data;
                    document.getElementById('modalStudentName').textContent = `${d.prefix || ''}${d.first_name} ${d.last_name}`;
                    document.getElementById('modalStudentSub').textContent = `รหัส นศ: ${d.student_id || '-'} | สาขา: ${d.major} | วันที่บันทึก: ${d.created_at}`;

                    let ansTable = '';
                    if (d.answers && d.answers.length > 0) {
                        let curCat = '';
                        d.answers.forEach(a => {
                            if (a.category !== curCat) {
                                curCat = a.category;
                                ansTable += `<tr class="bg-slate-100 font-bold text-slate-800"><td colspan="2" class="p-2">${curCat}</td></tr>`;
                            }
                            ansTable += `
                                <tr class="border-b border-slate-100">
                                    <td class="p-2 text-slate-700">${a.question_text}</td>
                                    <td class="p-2 text-center font-bold text-orange-600 w-16">${a.score} / 4</td>
                                </tr>
                            `;
                        });
                    }

                    body.innerHTML = `
                        <!-- ตอนที่ 1: ข้อมูลทั่วไป -->
                        <div class="bg-slate-50 p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 space-y-2">
                            <h4 class="font-bold text-slate-900 border-b border-slate-200 pb-1.5 flex items-center gap-1.5 text-xs sm:text-sm">
                                <span class="w-5 h-5 rounded-md bg-orange-600 text-white text-[10px] flex items-center justify-center shrink-0">1</span>
                                <span>ข้อมูลทั่วไปของบัณฑิต</span>
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3 pt-1 text-xs">
                                <div><span class="text-slate-400">เพศ:</span> ${d.gender === 'male' ? 'ชาย' : 'หญิง'}</div>
                                <div><span class="text-slate-400">ประเภท:</span> ${d.study_type === 'regular' ? 'ภาคปกติ' : 'ภาคสมทบ'}</div>
                                <div><span class="text-slate-400">วุฒิ:</span> ${d.degree || '-'}</div>
                                <div><span class="text-slate-400">GPA:</span> ${d.gpa || '-'}</div>
                                <div><span class="text-slate-400">โทรศัพท์:</span> ${d.contact_phone || '-'}</div>
                                <div><span class="text-slate-400">อีเมล:</span> ${d.contact_email || '-'}</div>
                                <div class="col-span-1 sm:col-span-2"><span class="text-slate-400">ที่อยู่ติดต่อ:</span> ${d.contact_address || '-'}</div>
                            </div>
                        </div>

                        <!-- ตอนที่ 2: การสมัครงานและภาวะการทำงาน -->
                        <div class="bg-slate-50 p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 space-y-2">
                            <h4 class="font-bold text-slate-900 border-b border-slate-200 pb-1.5 flex items-center gap-1.5 text-xs sm:text-sm">
                                <span class="w-5 h-5 rounded-md bg-orange-600 text-white text-[10px] flex items-center justify-center shrink-0">2</span>
                                <span>การสมัครงานและการทำงาน</span>
                            </h4>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 sm:gap-3 pt-1 text-xs">
                                <div><span class="text-slate-400">สถานะปัจจุบัน:</span> <strong>${d.employment_status === 'employed' ? 'มีงานทำแล้ว' : (d.employment_status === 'studying' ? 'กำลังศึกษาต่อ' : 'กำลังหางาน')}</strong></div>
                                <div><span class="text-slate-400">ตำแหน่งงาน:</span> ${d.job_position || d.job_position_other || '-'}</div>
                                <div><span class="text-slate-400">สถานที่ทำงาน:</span> ${d.workplace_name || '-'}</div>
                                <div><span class="text-slate-400">ความตรงสาย:</span> ${d.job_relevance === 'direct' ? 'สอดคล้องกับสาขา' : 'ไม่สอดคล้อง'}</div>
                                <div><span class="text-slate-400">ประเภทหน่วยงาน:</span> ${d.workplace_type || '-'}</div>
                                <div><span class="text-slate-400">ช่วงรายได้:</span> ${d.salary_range || '-'}</div>
                                <div class="col-span-1 sm:col-span-2 lg:col-span-3"><span class="text-slate-400">เหตุผลที่ได้งาน:</span> ${Array.isArray(d.job_acquisition_reasons) ? d.job_acquisition_reasons.join(', ') : '-'}</div>
                            </div>
                        </div>

                        <!-- ตอนที่ 3: คะแนนผลการประเมินตนเอง -->
                        <div class="bg-white p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 space-y-2">
                            <div class="flex items-center justify-between border-b border-slate-200 pb-1.5">
                                <h4 class="font-bold text-slate-900 flex items-center gap-1.5 text-xs sm:text-sm">
                                    <span class="w-5 h-5 rounded-md bg-orange-600 text-white text-[10px] flex items-center justify-center shrink-0">3</span>
                                    <span>ผลการประเมินตนเอง (มาตราส่วน 4 ระดับ)</span>
                                </h4>
                                <span class="font-bold text-orange-600 text-xs sm:text-sm">เฉลี่ยรวม: ${d.overall_score || '-'} / 4.00</span>
                            </div>
                            <div class="max-h-60 overflow-y-auto border border-slate-200 rounded-xl">
                                <table class="w-full text-left text-xs">${ansTable}</table>
                            </div>
                        </div>

                        <!-- ตอนที่ 4: ข้อเสนอแนะ -->
                        <div class="bg-slate-50 p-3.5 sm:p-4 rounded-2xl border border-slate-200/80 space-y-3">
                            <h4 class="font-bold text-slate-900 border-b border-slate-200 pb-1.5 flex items-center gap-1.5 text-xs sm:text-sm">
                                <span class="w-5 h-5 rounded-md bg-orange-600 text-white text-[10px] flex items-center justify-center shrink-0">4</span>
                                <span>ข้อเสนอแนะ</span>
                            </h4>
                            <div>
                                <strong class="text-slate-700 block mb-1 text-xs">ข้อเสนอแนะต่อรุ่นน้อง:</strong>
                                <p class="text-slate-600 bg-white p-2.5 rounded-xl border border-slate-200 whitespace-pre-line text-xs">${d.junior_suggestions || 'ไม่มีข้อเสนอแนะ'}</p>
                            </div>
                            <div>
                                <strong class="text-slate-700 block mb-1 text-xs">ข้อเสนอแนะต่อคณะ:</strong>
                                <p class="text-slate-600 bg-white p-2.5 rounded-xl border border-slate-200 whitespace-pre-line text-xs">${d.faculty_suggestions || 'ไม่มีข้อเสนอแนะ'}</p>
                            </div>
                        </div>
                    `;
                }
            } catch (err) {
                console.error(err);
                body.innerHTML = `<div class="py-8 text-center text-rose-500">เกิดข้อผิดพลาดในการโหลดรายละเอียด</div>`;
            }
        }

        function closeDetailModal() {
            document.getElementById('surveyDetailModal').classList.add('hidden');
        }

        // 4. Delete Survey
        async function deleteSurvey(id) {
            const confirmResult = await Swal.fire({
                title: 'ยืนยันการลบแบบสอบถาม',
                text: 'ท่านต้องการลบข้อมูลแบบสอบถามของบัณฑิตรายการนี้ใช่หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ลบข้อมูล',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b'
            });

            if (!confirmResult.isConfirmed) return;

            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const formData = new FormData();
                formData.append('action', 'adminDeleteGraduateSurvey');
                formData.append('id', id);
                formData.append('csrf_token', csrfToken);

                const res = await fetch(`../../api/index.php?action=adminDeleteGraduateSurvey&id=${id}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    body: formData
                });
                const json = await res.json();
                if (json.success) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: 'ลบข้อมูลเรียบร้อยแล้ว',
                        showConfirmButton: false,
                        timer: 2000
                    });
                    loadAllData();
                } else {
                    Swal.fire({ icon: 'error', title: 'ไม่สามารถลบได้', text: json.message });
                }
            } catch (err) {
                console.error(err);
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้' });
            }
        }
    </script>
</body>
</html>

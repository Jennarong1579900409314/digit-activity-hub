<?php

/**
 * คำนวณชั้นปีของนักศึกษาจากรหัสนักศึกษา (2 หลักแรก)
 * โดยเทียบกับปีการศึกษาปัจจุบัน
 */
function calculate_student_year($student_id) {
    if (empty($student_id) || strlen($student_id) < 2) {
        return 1;
    }

    $prefix = (int)substr($student_id, 0, 2);
    
    // คำนวณปีการศึกษาปัจจุบัน (เริ่มเดือนมิถุนายน)
    $current_year = (int)date('Y') + 543;
    $current_month = (int)date('n');
    
    $academic_year = $current_year;
    if ($current_month < 6) {
        $academic_year--;
    }
    
    $academic_prefix = (int)substr((string)$academic_year, -2);
    $year_level = $academic_prefix - $prefix + 1;
    
    if ($year_level < 1) $year_level = 1;
    if ($year_level > 4) $year_level = 4; // สมมติว่าเกิน 4 ให้ถือว่าเป็นปี 4 หรือมากกว่า
    
    return $year_level;
}

/**
 * ดึงข้อกำหนดกิจกรรมสำหรับแต่ละชั้นปี
 */
function get_activity_requirements($year_level) {
    global $pdo;
    if (!isset($pdo)) {
        require_once __DIR__ . '/../config/database.php';
    }
    
    $type = (string)$year_level;
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM activity_requirements WHERE program_type = ?");
        $stmt->execute([$type]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return [
                'mandatory_count' => (int)$row['mandatory_count'],
                'elective_count' => (int)$row['elective_count'],
                'mandatory_list' => json_decode($row['mandatory_list'], true) ?: [],
                'elective_list' => json_decode($row['elective_list'], true) ?: []
            ];
        }
    } catch (Exception $e) {
        error_log("Failed to fetch activity_requirements: " . $e->getMessage());
    }
    
    return [
        'mandatory_count' => 0,
        'elective_count' => 0,
        'mandatory_list' => [],
        'elective_list' => []
    ];
}

function get_combined_activity_requirements($program_type = '', $student_id = null) {
    if (mb_strpos($program_type ?? '', 'เทียบโอน') !== false) {
        return get_activity_requirements('transfer');
    }
    
    $req1 = get_activity_requirements('1');
    $req2 = get_activity_requirements('2');
    $req3 = get_activity_requirements('3');
    
    $start_year = 1;
    $current_year_level = 3;
    
    if (!empty($student_id)) {
        $prefix = (int)substr($student_id, 0, 2);
        if ($prefix == 68) {
            $start_year = 2;
        } elseif ($prefix <= 67 && $prefix > 0) {
            $start_year = 3;
        }
        $current_year_level = calculate_student_year($student_id);
    }
    
    $mandatory_count = 0;
    $elective_count = 0;
    $mandatory_list = [];
    $elective_list = [];
    
    if ($start_year <= 1 && $current_year_level >= 1) {
        $mandatory_count += $req1['mandatory_count'];
        $elective_count += $req1['elective_count'];
        $mandatory_list = array_merge($mandatory_list, $req1['mandatory_list']);
        $elective_list = array_merge($elective_list, $req1['elective_list']);
    }
    if ($start_year <= 2 && $current_year_level >= 2) {
        $mandatory_count += $req2['mandatory_count'];
        $elective_count += $req2['elective_count'];
        $mandatory_list = array_merge($mandatory_list, $req2['mandatory_list']);
        $elective_list = array_merge($elective_list, $req2['elective_list']);
    }
    if ($start_year <= 3 && $current_year_level >= 3) {
        $mandatory_count += $req3['mandatory_count'];
        $elective_count += $req3['elective_count'];
        $mandatory_list = array_merge($mandatory_list, $req3['mandatory_list']);
        $elective_list = array_merge($elective_list, $req3['elective_list']);
    }

    return [
        'mandatory_count' => $mandatory_count,
        'elective_count' => $elective_count,
        'mandatory_list' => array_unique($mandatory_list),
        'elective_list' => array_unique($elective_list)
    ];
}

function get_academic_year($dateStr) {
    $timestamp = strtotime($dateStr);
    if (!$timestamp) return '-';
    $year = (int)date('Y', $timestamp) + 543;
    $month = (int)date('n', $timestamp);
    if ($month < 6) {
        $year--;
    }
    return $year;
}

function analyze_student_activities($activities, $student_id, $program_type = '', $allow_other = false) {
    $year_level = calculate_student_year($student_id);
    if (mb_strpos($program_type ?? '', 'เทียบโอน') !== false) {
        $year_level = 'transfer';
    }
    // ใช้เกณฑ์รวม 3 ปีการศึกษาสำหรับการประเมินออกฝึกประสบการณ์วิชาชีพ
    $reqs = get_combined_activity_requirements($program_type, $student_id);
    
    $completed_mandatory = 0;
    $completed_elective = 0;
    
    // นับกิจกรรม (ป้องกันการนับซ้ำกิจกรรมเดิมถ้ามี)
    
    $start_year = 1;
    if (!empty($student_id)) {
        $prefix = (int)substr($student_id, 0, 2);
        if ($prefix == 68) {
            $start_year = 2;
        } elseif ($prefix <= 67 && $prefix > 0) {
            $start_year = 3;
        }
    }

    $counted_activities = [];
    $categorized_activities = [];

        $req1 = get_activity_requirements('1');
    $req2 = get_activity_requirements('2');
    $req3 = get_activity_requirements('3');

    foreach ($activities as $act) {
        $act_name = $act['title'] ?? $act['name'] ?? '';
        $act_id = $act['activity_id'] ?? $act['id'] ?? 0;
        
        if (in_array($act_id, $counted_activities)) continue;
        $counted_activities[] = $act_id;

        $act_type = 'other';
        $req_year = null;

        // ตรวจสอบว่าเป็นกิจกรรมบังคับหรือไม่
        if (is_activity_match($act_name, $reqs['mandatory_list'])) {
            $completed_mandatory++;
            $act_type = 'mandatory';
            
            // Check only valid years for this student
            $prefix = (int)substr($student_id, 0, 2);
            $start_year = 1;
            if ($prefix == 68) $start_year = 2;
            elseif ($prefix <= 67 && $prefix > 0) $start_year = 3;
            
            if ($start_year <= 1 && is_activity_match($act_name, $req1['mandatory_list'])) $req_year = 1;
            elseif ($start_year <= 2 && is_activity_match($act_name, $req2['mandatory_list'])) $req_year = 2;
            elseif ($start_year <= 3 && is_activity_match($act_name, $req3['mandatory_list'])) $req_year = 3;
        } 
        // นับเฉพาะกิจกรรมทางเลือกที่อยู่ในลิสต์เท่านั้น
        else if (is_activity_match($act_name, $reqs['elective_list'])) {
            $completed_elective++;
            $act_type = 'elective';
            
            // Check only valid years for this student
            $prefix = (int)substr($student_id, 0, 2);
            $start_year = 1;
            if ($prefix == 68) $start_year = 2;
            elseif ($prefix <= 67 && $prefix > 0) $start_year = 3;
            
            if ($start_year <= 1 && is_activity_match($act_name, $req1['elective_list'])) $req_year = 1;
            elseif ($start_year <= 2 && is_activity_match($act_name, $req2['elective_list'])) $req_year = 2;
            elseif ($start_year <= 3 && is_activity_match($act_name, $req3['elective_list'])) $req_year = 3;
        }
        
        if ($act_type === 'other' || empty($req_year)) {
            // Assign it to the student's CURRENT year level
            $current_yr = calculate_student_year($student_id);
            if ($current_yr > 3) $current_yr = 3;
            if (mb_strpos($program_type ?? '', 'เทียบโอน') !== false) {
                // If transfer, they just have one big bucket, but let's assign it to their start_year or current
                // Actually, transfer students just have 'transfer' requirements, but the dropdown shows Year 2/3 if their prefix is 68
                $req_year = $current_yr;
            } else {
                $req_year = $current_yr;
            }
        }

        $act['category'] = $act_type;
        $act['req_year'] = $req_year;
        $categorized_activities[] = $act;
    }

    // คำนวณจำนวนกิจกรรม "อื่นๆ" จาก categorized_activities
    $completed_other = 0;
    foreach ($categorized_activities as $c_act) {
        if ($c_act['category'] === 'other') {
            $completed_other++;
        }
    }

    // รวมกิจกรรมทางเลือกและกิจกรรมอื่นๆ เข้าด้วยกันเพื่อเป็นฐานในการหักลบ
    $total_usable_elective = $completed_elective;
    // กิจกรรมอื่นๆ จะนำมานับรวมเมื่อได้รับการอนุมัติสิทธิ์
    if ($allow_other) {
        $total_usable_elective += $completed_other;
    }

    // คำนวณการเทียบโอน (2 ทางเลือก/อื่นๆ = 1 บังคับ) โดยใช้เฉพาะกิจกรรมทางเลือกที่ "เกิน" จากที่กำหนด
    $mandatory_missing = max(0, $reqs['mandatory_count'] - $completed_mandatory);
    $substituted_mandatory = 0;
    
    // หากขาดกิจกรรมบังคับและมีกิจกรรมทางเลือกเหลือเฟือ (เกินกว่าที่กำหนดไว้)
    $excess_elective = max(0, $total_usable_elective - $reqs['elective_count']);
    if ($mandatory_missing > 0 && $excess_elective > 0) {
        // ใช้ 2 ทางเลือกแทน 1 บังคับ
        $max_substitution = floor($excess_elective / 2);
        $substituted_mandatory = min($mandatory_missing, $max_substitution);
        
        // หักลบกิจกรรมทางเลือกที่ถูกนำไปชดเชยแล้ว
        $total_usable_elective -= ($substituted_mandatory * 2);
    }
    
    $total_mandatory_equivalent = $completed_mandatory + $substituted_mandatory;
    $is_passed = ($total_mandatory_equivalent >= $reqs['mandatory_count']) && 
                 ($total_usable_elective >= $reqs['elective_count']);

    return [
        'year_level' => $year_level,
        'mandatory_completed' => $completed_mandatory,
        'mandatory_required' => $reqs['mandatory_count'],
        'elective_completed' => $total_usable_elective, // คงเหลือหลังจากหักชดเชย
        'elective_required' => $reqs['elective_count'],
        'substituted_mandatory' => $substituted_mandatory,
        'total_mandatory_equivalent' => $total_mandatory_equivalent,
        'is_passed' => $is_passed,
        'reqs' => $reqs,
        'categorized_activities' => $categorized_activities
    ];
}


function is_activity_match($act_name, $list) {
    if (empty($act_name) || !is_array($list)) return false;
    
    // Normalize input
    $clean_name = trim(mb_strtolower($act_name, 'UTF-8'));
    
    foreach ($list as $item) {
        $clean_item = trim(mb_strtolower($item, 'UTF-8'));
        if ($clean_item === '') continue;
        
        if ($clean_name === $clean_item || mb_strpos($clean_name, $clean_item, 0, 'UTF-8') !== false) {
            return true;
        }
    }
    return false;
}

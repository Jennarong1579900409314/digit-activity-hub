<?php

require_once __DIR__ . '/activity_points.php';

function portfolio_resolve_page($requestedPage, $totalPages) {
    $totalPages = max(1, (int)$totalPages);
    $page = (int)$requestedPage;
    if ($page < 1) {
        return 1;
    }
    if ($page > $totalPages) {
        return $totalPages;
    }
    return $page;
}

function portfolio_resolve_rank($totalPoints) {
    $totalPoints = (int)$totalPoints;
    if ($totalPoints >= 100) {
        return ['label' => 'Expert', 'color' => 'purple'];
    }
    if ($totalPoints >= 50) {
        return ['label' => 'Advanced', 'color' => 'emerald'];
    }
    if ($totalPoints >= 20) {
        return ['label' => 'Intermediate', 'color' => 'blue'];
    }
    return ['label' => 'Beginner', 'color' => 'slate'];
}

function normalize_student_major($rawMajor) {
    $cleaned = trim(preg_replace('/\s+/u', ' ', (string)$rawMajor));
    if ($cleaned === '' || $cleaned === 'ต่างคณะ/บุคคลภายนอก') {
        return $cleaned;
    }

    $canonicalMajors = [
        'วิศวกรรมคอมพิวเตอร์',
        'วิทยาการคอมพิวเตอร์',
        'เทคโนโลยีสื่อดิจิทัล',
        'เทคโนโลยีสารสนเทศ',
        'สื่อศิลปะและการออกแบบ',
        'เทคโนโลยีดิจิทัลเพื่อธุรกิจ',
    ];

    if (in_array($cleaned, $canonicalMajors, true)) {
        return $cleaned;
    }

    // Extract major inside parentheses first, e.g. "กราฟิกดีไซน์ (เทคโนโลยีสื่อดิจิทัล)"
    if (preg_match('/\(([^)]+)\)/u', $cleaned, $matches)) {
        $inner = trim($matches[1]);
        foreach ($canonicalMajors as $cm) {
            if ($inner === $cm || mb_strpos($inner, $cm, 0, 'UTF-8') !== false) {
                return $cm;
            }
        }
    }

    if (mb_strpos($cleaned, 'เทคโนโลยีสื่อดิจิทัล', 0, 'UTF-8') !== false) {
        return 'เทคโนโลยีสื่อดิจิทัล';
    }
    if (
        mb_strpos($cleaned, 'สื่อศิลปะและการออกแบบ', 0, 'UTF-8') !== false ||
        mb_strpos($cleaned, 'ศิลปะและการออกแบบ', 0, 'UTF-8') !== false ||
        mb_strpos($cleaned, 'สื่อกราฟิกดีไซน์', 0, 'UTF-8') !== false ||
        mb_strpos($cleaned, 'กราฟิกดีไซน์', 0, 'UTF-8') !== false
    ) {
        return 'สื่อศิลปะและการออกแบบ';
    }
    if (
        mb_strpos($cleaned, 'เทคโนโลยีสารสนเทศ', 0, 'UTF-8') !== false ||
        mb_strpos($cleaned, 'เทคโนโลยีสานสนเทศ', 0, 'UTF-8') !== false
    ) {
        return 'เทคโนโลยีสารสนเทศ';
    }
    if (
        mb_strpos($cleaned, 'เทคโนโลยีดิจิทัลเพื่อธุรกิจ', 0, 'UTF-8') !== false ||
        mb_strpos($cleaned, 'คอมพิวเตอร์ธุรกิจ', 0, 'UTF-8') !== false
    ) {
        return 'เทคโนโลยีดิจิทัลเพื่อธุรกิจ';
    }
    if (mb_strpos($cleaned, 'วิศวกรรมคอมพิวเตอร์', 0, 'UTF-8') !== false) {
        return 'วิศวกรรมคอมพิวเตอร์';
    }
    if (mb_strpos($cleaned, 'วิทยาการคอมพิวเตอร์', 0, 'UTF-8') !== false) {
        return 'วิทยาการคอมพิวเตอร์';
    }

    return $cleaned;
}

/**
 * Format official student program display name for certificates, transcripts, and official documents.
 * Standard DIGIT.CRRU naming rule:
 * - เทคโนโลยีสื่อดิจิทัล -> สาขาวิชากราฟิกดีไซน์ แขนงเทคโนโลยีสื่อดิจิทัล
 * - สื่อศิลปะและการออกแบบ -> สาขาวิชากราฟิกดีไซน์ แขนงสื่อศิลปะและการออกแบบ
 */
function format_official_student_major($rawMajor, $includePrefix = true) {
    $cleaned = trim(preg_replace('/\s+/u', ' ', (string)$rawMajor));
    if ($cleaned === '' || $cleaned === '-' || $cleaned === 'ไม่ระบุ') {
        return '';
    }

    // Strip any existing Thai program/major prefix before normalizing
    $stripPrefix = function ($text) {
        foreach (['โปรแกรมวิชา', 'สาขาวิชา'] as $pf) {
            if (mb_strpos($text, $pf, 0, 'UTF-8') === 0) {
                $text = mb_substr($text, mb_strlen($pf, 'UTF-8'), null, 'UTF-8');
            }
        }
        return trim($text);
    };

    if (mb_strpos($cleaned, 'แขนง', 0, 'UTF-8') !== false) {
        $base = $stripPrefix($cleaned);
        $base = preg_replace('/\s*\(\s*(แขนง[^)]+)\s*\)/u', ' $1', $base);
    } elseif (
        mb_strpos($cleaned, 'เทคโนโลยีสื่อดิจิทัล', 0, 'UTF-8') !== false ||
        mb_strpos($cleaned, 'เทคโนโลยีสื่อดิจิตอล', 0, 'UTF-8') !== false
    ) {
        $base = 'กราฟิกดีไซน์ แขนงเทคโนโลยีสื่อดิจิทัล';
    } elseif (
        mb_strpos($cleaned, 'สื่อศิลปะและการออกแบบ', 0, 'UTF-8') !== false ||
        mb_strpos($cleaned, 'ศิลปะและการออกแบบ', 0, 'UTF-8') !== false
    ) {
        $base = 'กราฟิกดีไซน์ แขนงสื่อศิลปะและการออกแบบ';
    } elseif ($cleaned === 'กราฟิกดีไซน์' || $cleaned === 'สื่อกราฟิกดีไซน์') {
        $base = 'กราฟิกดีไซน์';
    } elseif (mb_strpos($cleaned, 'เทคโนโลยีสานสนเทศ', 0, 'UTF-8') !== false) {
        $base = 'เทคโนโลยีสารสนเทศ';
    } else {
        $base = $stripPrefix($cleaned);
    }

    $base = trim(preg_replace('/\s+/u', ' ', (string)$base));
    if ($base === '') {
        return '';
    }

    return $includePrefix ? ('สาขาวิชา' . $base) : $base;
}

function portfolio_resolve_student_profile($student, $checkinFallback, $defaultName, $defaultMajor) {
    $profile = [
        'name' => $defaultName,
        'major' => $defaultMajor,
        'avatar_index' => 0,
    ];

    if (is_array($student) && !empty($student)) {
        $name = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
        $profile['name'] = $name !== '' ? $name : $defaultName;
        $profile['major'] = !empty($student['major']) ? normalize_student_major($student['major']) : $defaultMajor;
        $profile['avatar_index'] = is_numeric($student['avatar_index'] ?? null) ? (int)$student['avatar_index'] : 0;
        return $profile;
    }

    if (is_array($checkinFallback) && !empty($checkinFallback)) {
        $profile['name'] = !empty($checkinFallback['student_name']) ? $checkinFallback['student_name'] : $defaultName;
        $profile['major'] = !empty($checkinFallback['student_major']) ? normalize_student_major($checkinFallback['student_major']) : $defaultMajor;
    }

    return $profile;
}

function portfolio_prepare_activity_history($activities) {
    $preparedActivities = [];
    $totalPoints = 0;

    foreach ($activities as $activity) {
        $activityPoints = normalize_activity_points($activity['points'] ?? null);
        $totalPoints += $activityPoints;
        $activity['points'] = $activityPoints;
        $preparedActivities[] = $activity;
    }

    return [
        'activities' => $preparedActivities,
        'total_points' => $totalPoints,
    ];
}

function portfolio_paginate_activities($activities, $requestedPage, $limit = 10) {
    $limit = max(1, (int)$limit);
    $totalItems = count($activities);
    $totalPages = (int)(ceil($totalItems / $limit) ?: 1);
    $page = portfolio_resolve_page($requestedPage, $totalPages);
    $offset = ($page - 1) * $limit;

    return [
        'items' => array_slice($activities, $offset, $limit),
        'page' => $page,
        'limit' => $limit,
        'offset' => $offset,
        'total_items' => $totalItems,
        'total_pages' => $totalPages,
    ];
}

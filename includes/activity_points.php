<?php

const DEFAULT_ACTIVITY_POINTS = 0;

function default_activity_points() {
    return DEFAULT_ACTIVITY_POINTS;
}

function normalize_activity_points($points) {
    return is_numeric($points) ? (int)$points : DEFAULT_ACTIVITY_POINTS;
}

function sum_activity_points($activities) {
    $total = 0;
    foreach ($activities as $activity) {
        $total += normalize_activity_points($activity['points'] ?? null);
    }
    return $total;
}

function activity_points_sql_expression($column = 'points') {
    return 'COALESCE(' . $column . ', ' . DEFAULT_ACTIVITY_POINTS . ')';
}

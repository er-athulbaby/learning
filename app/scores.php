<?php
declare(strict_types=1);

function effective_score(array $row): ?float
{
    if ($row['status'] !== 'marked') return null;
    return $row['tutor_score'] !== null ? (float)$row['tutor_score'] : (float)$row['ai_score'];
}

/** Latest marked attempt per student+question (rows in any order). */
function latest_per_question(array $rows): array
{
    $out = [];
    foreach ($rows as $r) {
        if ($r['status'] !== 'marked') continue;
        $k = $r['student_id'] . '-' . $r['question_id'];
        if (!isset($out[$k]) || $r['id'] > $out[$k]['id']) $out[$k] = $r;
    }
    return array_values($out);
}

function group_average(array $latest, string $key): array
{
    $g = [];
    foreach ($latest as $r) {
        $k = $r[$key];
        $g[$k] ??= ['got' => 0.0, 'max' => 0.0, 'count' => 0];
        $g[$k]['got'] += effective_score($r);
        $g[$k]['max'] += (float)$r['max_marks'];
        $g[$k]['count']++;
    }
    foreach ($g as $k => $v) {
        $g[$k]['avg'] = $v['max'] > 0 ? round(100 * $v['got'] / $v['max'], 1) : 0.0;
    }
    return $g;
}

function weakest(array $groups, int $minCount = 2, int $n = 3): array
{
    $f = array_filter($groups, fn($g) => $g['count'] >= $minCount);
    uasort($f, fn($a, $b) => $a['avg'] <=> $b['avg']);
    return array_slice(array_keys($f), 0, $n);
}

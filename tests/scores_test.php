<?php
$r = fn(int $id, int $stu, int $q, string $status, ?float $ai, ?float $tutor, float $max = 4, int $sm = 1, int $ch = 1) => [
    'id' => $id, 'student_id' => $stu, 'question_id' => $q, 'status' => $status, 'ai_score' => $ai,
    'tutor_score' => $tutor, 'max_marks' => $max, 'submodule_id' => $sm, 'chapter_id' => $ch,
];

check('tutor score wins over AI', effective_score($r(1, 1, 1, 'marked', 2, 3)) === 3.0);
check('AI score used when no override', effective_score($r(1, 1, 1, 'marked', 2, null)) === 2.0);
check('unmarked submission has no score', effective_score($r(1, 1, 1, 'failed', null, null)) === null);

$rows = [
    $r(1, 1, 1, 'marked', 1, null),
    $r(2, 1, 1, 'marked', 4, null),
    $r(3, 1, 1, 'failed', null, null),
    $r(4, 2, 1, 'marked', 2, null),
];
$latest = latest_per_question($rows);
check('latest marked attempt per student+question', count($latest) === 2 && $latest[0]['id'] === 2 && $latest[1]['id'] === 4);

$g = group_average($latest, 'chapter_id');
check('group average is marks-weighted percent', $g[1]['avg'] === 75.0 && $g[1]['count'] === 2);

$groups = [
    10 => ['avg' => 80.0, 'count' => 3],
    11 => ['avg' => 40.0, 'count' => 2],
    12 => ['avg' => 10.0, 'count' => 1],
    13 => ['avg' => 55.0, 'count' => 5],
];
check('weakest skips groups with too few attempts', weakest($groups, 2, 2) === [11, 13]);

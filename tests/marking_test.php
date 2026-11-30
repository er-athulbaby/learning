<?php
$scheme = [['step' => 'Split middle term', 'marks' => 1], ['step' => 'Factorise', 'marks' => 1], ['step' => 'Roots', 'marks' => 2]];
$good = [
    'readable' => true,
    'steps' => [
        ['step' => 'a', 'awarded' => 1, 'max' => 1, 'comment' => 'ok'],
        ['step' => 'b', 'awarded' => 5, 'max' => 9, 'comment' => 'x'],
        ['step' => 'c', 'awarded' => 0.74, 'max' => 2, 'comment' => 'y'],
    ],
    'total' => 99, 'max_total' => 99, 'mistake_type' => 'sign', 'weak_topic' => 'factorisation',
    'feedback' => 'Good start.', 'hint' => 'Check signs.',
];

$v = validate_marking($good, $scheme);
check('step marks capped at scheme max', $v['steps'][1]['awarded'] === 1.0 && $v['steps'][1]['max'] === 1.0);
check('awarded rounded to halves', $v['steps'][2]['awarded'] === 0.5);
check('total recomputed, model total ignored', $v['total'] === 2.5 && $v['max_total'] === 4.0);
check('scheme step text used', $v['steps'][0]['step'] === 'Split middle term');
check('unreadable passes through', validate_marking(['readable' => false], $scheme) === ['readable' => false]);
check('wrong step count rejected', throws(fn() => validate_marking(['steps' => array_slice($good['steps'], 0, 2)] + $good, $scheme)));
check('unknown mistake type rejected', throws(fn() => validate_marking(['mistake_type' => 'luck'] + $good, $scheme)));
check('empty feedback rejected', throws(fn() => validate_marking(['feedback' => ''] + $good, $scheme)));
check('negative marks floored at 0', validate_marking(['steps' => [['awarded' => -2] + $good['steps'][0], $good['steps'][1], $good['steps'][2]]] + $good, $scheme)['steps'][0]['awarded'] === 0.0);

check('JSON in code fences parsed', parse_ai_json("```json\n{\"a\":1}\n```") === ['a' => 1]);
check('non-JSON reply rejected', throws(fn() => parse_ai_json('Sorry, I cannot help')));

$o = apply_override($v['steps'], ['1', '0', '3']);
check('override capped and totalled', $o['steps'][2]['awarded'] === 2.0 && $o['total'] === 3.0);
check('override keeps comments', $o['steps'][0]['comment'] === 'ok');

check('steps text parsed', parse_steps("1 | Split\n\n1.5 | Roots ") === [['step' => 'Split', 'marks' => 1.0], ['step' => 'Roots', 'marks' => 1.5]]);
check('bad steps line rejected', throws(fn() => parse_steps('Split the term')));
check('empty steps rejected', throws(fn() => parse_steps("  \n ")));
check('steps round-trip to text', steps_to_text([['step' => 'Split', 'marks' => 1.0], ['step' => 'Roots', 'marks' => 1.5]]) === "1 | Split\n1.5 | Roots");

$s = validate_suggestions(['questions' => [
    ['question_text' => 'Q', 'solution_text' => 'S', 'steps' => [['step' => 'a', 'marks' => 1], ['step' => 'b', 'marks' => 1.5]]],
    ['question_text' => '', 'solution_text' => 'S', 'steps' => []],
]]);
check('valid suggestion kept, invalid dropped', count($s) === 1 && $s[0]['max_marks'] === 2.5);

check('marking prompt lists every step with max', str_contains(marking_prompt('Q', 'S', $scheme), '3. Roots (max 2 marks)'));

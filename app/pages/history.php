<?php
$rows = q('SELECT sub.*, q.question_text, c.number AS ch
           FROM submissions sub JOIN questions q ON q.id = sub.question_id
           JOIN submodules sm ON sm.id = q.submodule_id JOIN chapters c ON c.id = sm.chapter_id
           WHERE sub.student_id = ? ORDER BY sub.id DESC LIMIT 200', [$user['id']])->fetchAll();
layout_start('My answers');
if (!$rows) echo '<p>No answers yet. Pick a chapter to start.</p>';
echo '<ul class="list">';
foreach ($rows as $s) {
    printf('<li><a href="index.php?page=question&id=%d"><span>Ch %d · %s<br><small>%s</small></span><small>%s</small></a></li>',
        $s['question_id'], $s['ch'], e(mb_strimwidth($s['question_text'], 0, 70, '…')), e($s['created_at']), e(status_label($s)));
}
echo '</ul>';
layout_end();

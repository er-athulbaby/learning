<?php
$sm = q('SELECT sm.*, c.title AS chapter_title FROM submodules sm JOIN chapters c ON c.id = sm.chapter_id WHERE sm.id = ?',
    [(int)($_GET['sub'] ?? 0)])->fetch() ?: not_found();
$latest = [];
foreach (submission_rows($user['id']) as $r) $latest[$r['question_id']] = $r; // oldest first → last wins
$qs = q('SELECT id, question_text, max_marks FROM questions WHERE submodule_id = ? AND approved = 1 ORDER BY sort_order, id', [$sm['id']])->fetchAll();

layout_start($sm['title']);
printf('<p><a href="index.php?page=submodules&chapter=%d">← %s</a></p>', $sm['chapter_id'], e($sm['chapter_title']));
if (!$qs) echo '<p>No questions here yet.</p>';
echo '<ol class="list">';
foreach ($qs as $qq) {
    $r = $latest[$qq['id']] ?? null;
    $status = match (true) {
        $r === null => 'Not tried',
        $r['status'] === 'marked' => fmt(effective_score($r)) . '/' . fmt($qq['max_marks']),
        $r['status'] === 'marking' => 'Marking…',
        default => 'Try again',
    };
    printf('<li><a href="index.php?page=question&id=%d"><span>%s</span><small>%s</small></a></li>',
        $qq['id'], e(mb_strimwidth($qq['question_text'], 0, 90, '…')), e($status));
}
echo '</ol>';
layout_end();

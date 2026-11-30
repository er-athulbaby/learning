<?php
$ch = q('SELECT * FROM chapters WHERE id = ?', [(int)($_GET['chapter'] ?? 0)])->fetch() ?: not_found();
$avg = group_average(latest_per_question(submission_rows($user['id'])), 'submodule_id');
$totals = q('SELECT submodule_id, COUNT(*) FROM questions WHERE approved = 1 GROUP BY submodule_id')->fetchAll(PDO::FETCH_KEY_PAIR);
layout_start($ch['number'] . '. ' . $ch['title']);
echo '<p><a href="index.php?page=chapters">← All chapters</a></p><ul class="list">';
foreach (q('SELECT id, title FROM submodules WHERE chapter_id = ? ORDER BY sort_order', [$ch['id']]) as $sm) {
    printf('<li><a href="index.php?page=questions&sub=%d"><span>%s</span><small>%s</small></a></li>',
        $sm['id'], e($sm['title']), progress_text($avg[$sm['id']] ?? null, (int)($totals[$sm['id']] ?? 0)));
}
echo '</ul>';
layout_end();

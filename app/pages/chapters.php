<?php
$avg = group_average(latest_per_question(submission_rows($user['id'])), 'chapter_id');
$totals = q('SELECT sm.chapter_id, COUNT(*) FROM questions q JOIN submodules sm ON sm.id = q.submodule_id
             WHERE q.approved = 1 GROUP BY sm.chapter_id')->fetchAll(PDO::FETCH_KEY_PAIR);
layout_start('Chapters');
echo '<ul class="list">';
foreach (q('SELECT id, number, title FROM chapters ORDER BY number') as $c) {
    printf('<li><a href="index.php?page=submodules&chapter=%d"><span>%d. %s</span><small>%s</small></a></li>',
        $c['id'], $c['number'], e($c['title']), progress_text($avg[$c['id']] ?? null, (int)($totals[$c['id']] ?? 0)));
}
echo '</ul>';
layout_end();

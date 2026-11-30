<?php
$st = q("SELECT id, name, username FROM users WHERE id = ? AND role = 'student'", [(int)($_GET['id'] ?? 0)])->fetch() ?: not_found();
$latest = latest_per_question(submission_rows($st['id']));
$byCh = group_average($latest, 'chapter_id');
$bySm = group_average($latest, 'submodule_id');
$weak = weakest($bySm);
$sms = q('SELECT sm.id, sm.title, sm.chapter_id, c.number, c.title AS chapter_title
          FROM submodules sm JOIN chapters c ON c.id = sm.chapter_id ORDER BY c.number, sm.sort_order')->fetchAll();
$names = array_column($sms, 'title', 'id');
$recent = q('SELECT sub.*, q.question_text FROM submissions sub JOIN questions q ON q.id = sub.question_id
             WHERE sub.student_id = ? ORDER BY sub.id DESC LIMIT 20', [$st['id']])->fetchAll();

layout_start($st['name']);
echo '<p class="small">Username: ' . e($st['username']) . '</p>';
if ($weak) {
    echo '<p class="warn"><strong>Weakest topics:</strong> ' . e(implode(', ', array_map(fn($id) => $names[$id], $weak))) . '</p>';
}
echo '<div class="table-wrap"><table><tr><th>Chapter / topic</th><th>Average</th><th>Answered</th></tr>';
$lastCh = null;
foreach ($sms as $sm) {
    if ($sm['chapter_id'] !== $lastCh) {
        $a = $byCh[$sm['chapter_id']] ?? null;
        printf('<tr><th>%d. %s</th><th>%s</th><th>%d</th></tr>', $sm['number'], e($sm['chapter_title']), $a ? fmt($a['avg']) . '%' : '–', $a['count'] ?? 0);
        $lastCh = $sm['chapter_id'];
    }
    $a = $bySm[$sm['id']] ?? null;
    if (!$a) continue;
    printf('<tr class="%s"><td>&nbsp;&nbsp;%s</td><td>%s%%</td><td>%d</td></tr>', in_array($sm['id'], $weak, true) ? 'weak' : '', e($sm['title']), fmt($a['avg']), $a['count']);
}
echo '</table></div>';

echo '<h2>Recent answers</h2><ul class="list">';
foreach ($recent as $s) {
    printf('<li><a href="index.php?page=t_review&id=%d"><span>%s<br><small>%s</small></span><small>%s</small></a></li>',
        $s['id'], e(mb_strimwidth($s['question_text'], 0, 70, '…')), e($s['created_at']), e(status_label($s)));
}
echo '</ul>';
layout_end();

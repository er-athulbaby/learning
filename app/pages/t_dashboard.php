<?php
$students = q("SELECT u.id, u.name, MAX(s.created_at) AS last_at,
                      COALESCE(SUM(s.created_at >= NOW() - INTERVAL 7 DAY), 0) AS week
               FROM users u LEFT JOIN submissions s ON s.student_id = u.id
               WHERE u.role = 'student' AND u.active = 1
               GROUP BY u.id, u.name ORDER BY last_at DESC")->fetchAll();
$avg = group_average(latest_per_question(submission_rows()), 'chapter_id');
$todo = (int)q("SELECT COUNT(*) FROM submissions WHERE status = 'marked' AND reviewed_at IS NULL")->fetchColumn();
$usage = q("SELECT ai_provider, ai_model,
                   SUM(created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')) AS this_month,
                   SUM(reviewed_at IS NOT NULL) AS reviewed,
                   SUM(reviewed_at IS NOT NULL AND tutor_score <> ai_score) AS changed
            FROM submissions WHERE ai_provider IS NOT NULL
            GROUP BY ai_provider, ai_model ORDER BY this_month DESC")->fetchAll();

layout_start('Dashboard');
printf('<p><a class="button" href="index.php?page=t_review">%d answer%s waiting for review</a></p>', $todo, $todo === 1 ? '' : 's');

echo '<h2>Students</h2>';
if (!$students) echo '<p>No students yet. <a href="index.php?page=t_students">Add students</a>.</p>';
echo '<div class="table-wrap"><table><tr><th>Name</th><th>Answers this week</th><th>Last active</th></tr>';
foreach ($students as $s) {
    printf('<tr class="%s"><td><a href="index.php?page=t_student&id=%d">%s</a></td><td>%d</td><td>%s</td></tr>',
        $s['week'] ? '' : 'quiet', $s['id'], e($s['name']), $s['week'], e($s['last_at'] ?? 'never'));
}
echo '</table></div><p class="small">Highlighted: no answers in the last 7 days.</p>';

echo '<h2>Group average by chapter</h2><div class="table-wrap"><table><tr><th>Chapter</th><th>Average</th><th>Questions answered</th></tr>';
foreach (q('SELECT id, number, title FROM chapters ORDER BY number') as $c) {
    $a = $avg[$c['id']] ?? null;
    printf('<tr><td>%d. %s</td><td>%s</td><td>%d</td></tr>', $c['number'], e($c['title']), $a ? fmt($a['avg']) . '%' : '–', $a['count'] ?? 0);
}
echo '</table></div>';

echo '<h2>AI marking</h2><div class="table-wrap"><table><tr><th>Provider / model</th><th>This month</th><th>Marks you changed</th></tr>';
foreach ($usage as $u) {
    printf('<tr><td>%s / %s</td><td>%d</td><td>%s</td></tr>',
        e(AI_PROVIDERS[$u['ai_provider']] ?? $u['ai_provider']), e($u['ai_model']), $u['this_month'],
        $u['reviewed'] ? sprintf('%d of %d reviewed (%s%%)', $u['changed'], $u['reviewed'], fmt(100 * $u['changed'] / $u['reviewed'])) : 'none reviewed yet');
}
echo '</table></div>';
layout_end();

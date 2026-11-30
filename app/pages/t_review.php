<?php
$id = (int)($_GET['id'] ?? 0);

if ($id === 0) {
    $show = ($_GET['show'] ?? 'todo') === 'all' ? 'all' : 'todo';
    $where = $show === 'all' ? '1 = 1' : "sub.status = 'marked' AND sub.reviewed_at IS NULL";
    $rows = q("SELECT sub.*, u.name, q.question_text FROM submissions sub
               JOIN users u ON u.id = sub.student_id JOIN questions q ON q.id = sub.question_id
               WHERE $where ORDER BY sub.id DESC LIMIT 100")->fetchAll();
    layout_start('Review answers');
    echo $show === 'all'
        ? '<p><a href="index.php?page=t_review">Show only waiting for review</a></p>'
        : '<p><a href="index.php?page=t_review&show=all">Show all answers</a></p>';
    if (!$rows) echo '<p>Nothing here.</p>';
    echo '<ul class="list">';
    foreach ($rows as $s) {
        printf('<li><a href="index.php?page=t_review&id=%d"><span>%s · %s<br><small>%s</small></span><small>%s</small></a></li>',
            $s['id'], e($s['name']), e(mb_strimwidth($s['question_text'], 0, 60, '…')), e($s['created_at']), e(status_label($s)));
    }
    echo '</ul>';
    layout_end();
    return;
}

$s = q('SELECT sub.*, u.name, q.question_text, q.solution_text FROM submissions sub
        JOIN users u ON u.id = sub.student_id JOIN questions q ON q.id = sub.question_id WHERE sub.id = ?', [$id])->fetch() ?: not_found();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if ($s['status'] !== 'marked') not_found();
    $ai = json_decode($s['ai_result'], true);
    $o = apply_override($ai['steps'], (array)($_POST['awarded'] ?? []));
    $note = trim((string)($_POST['note'] ?? ''));
    q('UPDATE submissions SET tutor_steps = ?, tutor_score = ?, tutor_note = ?, reviewed_at = NOW() WHERE id = ?',
        [json_encode($o['steps']), $o['total'], $note === '' ? null : $note, $id]);
    redirect('t_review', ['id' => $id, 'saved' => 1]);
}

layout_start('Review: ' . $s['name']);
echo '<p><a href="index.php?page=t_review">← Back to list</a> · <a href="index.php?page=t_student&id=' . (int)$s['student_id'] . '">' . e($s['name']) . '</a></p>';
if (isset($_GET['saved'])) echo '<p class="badge">✓ Saved. The student now sees your marks.</p>';
echo '<div class="card question">' . e($s['question_text']) . '</div>';
echo '<details class="card"><summary>Reference solution</summary><p class="question">' . e($s['solution_text']) . '</p></details>';
echo '<p><a href="photo.php?id=' . $id . '" target="_blank"><img class="photo" src="photo.php?id=' . $id . '" alt="Student answer photo"></a></p>';
echo '<div class="card">';
render_result($s, true);
echo '</div>';

if ($s['status'] === 'marked') {
    $steps = $s['tutor_steps'] !== null ? json_decode($s['tutor_steps'], true) : json_decode($s['ai_result'], true)['steps'];
    echo '<h2>Your marks</h2><form method="post" class="card">' . csrf_field();
    foreach ($steps as $i => $st) {
        printf('<label>%s (max %s)<input type="number" name="awarded[%d]" value="%s" min="0" max="%s" step="0.5" required></label>',
            e($st['step']), fmt($st['max']), $i, fmt($st['awarded']), fmt($st['max']));
    }
    printf('<label>Note to student (optional)<textarea name="note">%s</textarea></label>', e($s['tutor_note']));
    echo '<button>Save review</button></form>';
}
layout_end();

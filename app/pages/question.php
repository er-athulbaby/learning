<?php
$qq = q('SELECT q.*, sm.title AS sm_title FROM questions q JOIN submodules sm ON sm.id = q.submodule_id
         WHERE q.id = ? AND q.approved = 1', [(int)($_GET['id'] ?? 0)])->fetch() ?: not_found();
$subs = q('SELECT * FROM submissions WHERE student_id = ? AND question_id = ? ORDER BY id DESC', [$user['id'], $qq['id']])->fetchAll();

layout_start('Question');
printf('<p><a href="index.php?page=questions&sub=%d">← %s</a></p>', $qq['submodule_id'], e($qq['sm_title']));
echo '<div class="card question">' . e($qq['question_text']) . '<p class="small">' . fmt($qq['max_marks']) . ' marks</p></div>';
?>
<form class="card" method="post" action="index.php?page=submit" enctype="multipart/form-data" data-photo-upload>
  <?= csrf_field() ?>
  <input type="hidden" name="question_id" value="<?= (int)$qq['id'] ?>">
  <label>Photo of your working<input type="file" name="photo" accept="image/*" required></label>
  <button><?= $subs ? 'Submit another answer' : 'Submit answer' ?></button>
  <p class="upload-status small" role="status"></p>
</form>
<?php
if ($subs) {
    echo '<h2>Your latest answer</h2><div class="card">';
    printf('<p><a href="photo.php?id=%d" target="_blank">View your photo</a> · <small>%s</small></p>', $subs[0]['id'], e($subs[0]['created_at']));
    render_result($subs[0]);
    echo '</div>';
    if (count($subs) > 1) {
        echo '<h2>Earlier attempts</h2><ul class="list">';
        foreach (array_slice($subs, 1) as $s) {
            printf('<li><span>%s</span><small>%s</small></li>', e($s['created_at']), e(status_label($s)));
        }
        echo '</ul>';
    }
}
layout_end();

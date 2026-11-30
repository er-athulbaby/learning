<?php
$subId = (int)($_GET['sub'] ?? $_POST['sub'] ?? 0);
$sms = q('SELECT sm.id, sm.title, c.number, c.title AS chapter_title FROM submodules sm
          JOIN chapters c ON c.id = sm.chapter_id ORDER BY c.number, sm.sort_order')->fetchAll();
$byId = array_column($sms, null, 'id');
if (!isset($byId[$subId])) $subId = (int)$sms[0]['id'];
$sm = $byId[$subId];
$msg = null;
$error = null;
$form = ['id' => 0, 'question_text' => '', 'solution_text' => '', 'steps_text' => '', 'source' => 'ncert', 'approved' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'save') {
            $form = [
                'id' => (int)($_POST['id'] ?? 0),
                'question_text' => trim((string)($_POST['question_text'] ?? '')),
                'solution_text' => trim((string)($_POST['solution_text'] ?? '')),
                'steps_text' => (string)($_POST['steps'] ?? ''),
                'source' => in_array($_POST['source'] ?? '', ['ncert', 'ai', 'tutor'], true) ? $_POST['source'] : 'tutor',
                'approved' => isset($_POST['approved']) ? 1 : 0,
            ];
            if ($form['question_text'] === '' || $form['solution_text'] === '') throw new InvalidArgumentException('Question and solution are both required.');
            $steps = parse_steps($form['steps_text']);
            $max = array_sum(array_column($steps, 'marks'));
            if ($form['id']) {
                q('UPDATE questions SET question_text = ?, solution_text = ?, steps = ?, max_marks = ?, source = ?, approved = ? WHERE id = ?',
                    [$form['question_text'], $form['solution_text'], json_encode($steps), $max, $form['source'], $form['approved'], $form['id']]);
            } else {
                q('INSERT INTO questions (submodule_id, question_text, solution_text, steps, max_marks, source, approved, sort_order)
                   SELECT ?, ?, ?, ?, ?, ?, ?, COALESCE(MAX(sort_order), 0) + 1 FROM questions WHERE submodule_id = ?',
                    [$subId, $form['question_text'], $form['solution_text'], json_encode($steps), $max, $form['source'], $form['approved'], $subId]);
            }
            redirect('t_questions', ['sub' => $subId, 'msg' => 'Saved.']);
        } elseif ($action === 'toggle') {
            q('UPDATE questions SET approved = 1 - approved WHERE id = ?', [(int)$_POST['id']]);
            redirect('t_questions', ['sub' => $subId]);
        } elseif ($action === 'suggest') {
            $n = max(1, min(5, (int)($_POST['n'] ?? 3)));
            $existing = q('SELECT question_text FROM questions WHERE submodule_id = ?', [$subId])->fetchAll(PDO::FETCH_COLUMN);
            extend_time(180);
            session_write_close();
            $text = ai_complete(ai_config(), suggest_prompt($sm['chapter_title'], $sm['title'], $existing, $n), null, SUGGEST_SCHEMA);
            $added = 0;
            foreach (validate_suggestions(parse_ai_json($text)) as $sq) {
                q("INSERT INTO questions (submodule_id, question_text, solution_text, steps, max_marks, source, approved, sort_order)
                   SELECT ?, ?, ?, ?, ?, 'ai', 0, COALESCE(MAX(sort_order), 0) + 1 FROM questions WHERE submodule_id = ?",
                    [$subId, $sq['question_text'], $sq['solution_text'], json_encode($sq['steps']), $sq['max_marks'], $subId]);
                $added++;
            }
            redirect('t_questions', ['sub' => $subId, 'msg' => "$added AI draft(s) added. Check them, edit if needed, then approve."]);
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $row = q('SELECT * FROM questions WHERE id = ? AND submodule_id = ?', [(int)$_GET['edit'], $subId])->fetch() ?: not_found();
    $form = ['id' => (int)$row['id'], 'question_text' => $row['question_text'], 'solution_text' => $row['solution_text'],
        'steps_text' => steps_to_text(json_decode($row['steps'], true)), 'source' => $row['source'], 'approved' => (int)$row['approved']];
}
$questions = q('SELECT * FROM questions WHERE submodule_id = ? ORDER BY approved, sort_order, id', [$subId])->fetchAll();

layout_start('Questions');
$msg = $_GET['msg'] ?? null;
if ($msg) echo '<p class="badge">' . e($msg) . '</p>';
if ($error) echo '<p class="warn">' . e($error) . '</p>';
?>
<form method="get" class="card row">
  <input type="hidden" name="page" value="t_questions">
  <select name="sub" onchange="this.form.submit()">
  <?php foreach ($sms as $o): ?>
    <option value="<?= (int)$o['id'] ?>" <?= $o['id'] === $subId ? 'selected' : '' ?>><?= (int)$o['number'] ?>. <?= e($o['chapter_title']) ?> – <?= e($o['title']) ?></option>
  <?php endforeach ?>
  </select>
</form>

<ul class="list">
<?php foreach ($questions as $qq): ?>
  <li><span><?= e(mb_strimwidth($qq['question_text'], 0, 80, '…')) ?><br>
    <small><?= fmt($qq['max_marks']) ?> marks · <?= e($qq['source']) ?> · <?= $qq['approved'] ? 'visible to students' : '<strong>hidden (draft)</strong>' ?></small></span>
    <span class="row">
      <a href="index.php?page=t_questions&sub=<?= $subId ?>&edit=<?= (int)$qq['id'] ?>">Edit</a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="sub" value="<?= $subId ?>"><input type="hidden" name="id" value="<?= (int)$qq['id'] ?>">
        <button class="secondary"><?= $qq['approved'] ? 'Hide' : 'Approve' ?></button></form>
    </span></li>
<?php endforeach ?>
</ul>

<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="sub" value="<?= $subId ?>"><input type="hidden" name="id" value="<?= $form['id'] ?>">
  <h2><?= $form['id'] ? 'Edit question' : 'Add a question' ?></h2>
  <label>Question<textarea name="question_text" required><?= e($form['question_text']) ?></textarea></label>
  <label>Worked solution<textarea name="solution_text" required><?= e($form['solution_text']) ?></textarea></label>
  <label>Marking steps, one per line as "marks | step"<textarea name="steps" required placeholder="1 | Split the middle term&#10;1 | Factorise&#10;1 | Both roots"><?= e($form['steps_text']) ?></textarea></label>
  <label>Source<select name="source">
    <?php foreach (['ncert' => 'NCERT', 'tutor' => 'My own', 'ai' => 'AI suggestion'] as $v => $l): ?>
      <option value="<?= $v ?>" <?= $form['source'] === $v ? 'selected' : '' ?>><?= $l ?></option>
    <?php endforeach ?></select></label>
  <label><input type="checkbox" name="approved" value="1" <?= $form['approved'] ? 'checked' : '' ?>> Visible to students</label>
  <button>Save question</button>
  <?php if ($form['id']): ?> <a href="index.php?page=t_questions&sub=<?= $subId ?>">Cancel</a><?php endif ?>
</form>

<form method="post" class="card row">
  <?= csrf_field() ?><input type="hidden" name="action" value="suggest"><input type="hidden" name="sub" value="<?= $subId ?>">
  <span>AI: suggest</span><input type="number" name="n" value="3" min="1" max="5" style="width:5rem"><span>new questions (saved as hidden drafts)</span>
  <button class="secondary">Suggest</button>
</form>
<?php layout_end();

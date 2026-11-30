<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('home');
csrf_check();
$qid = (int)($_POST['question_id'] ?? 0);
if (!q('SELECT id FROM questions WHERE id = ? AND approved = 1', [$qid])->fetch()) json_out(['ok' => false, 'error' => 'Question not found.']);

$limit = (int)setting('daily_limit', '10');
$today = (int)q('SELECT COUNT(*) FROM submissions WHERE student_id = ? AND created_at >= CURDATE()', [$user['id']])->fetchColumn();
if ($today >= $limit) json_out(['ok' => false, 'error' => "You've reached today's limit of $limit answers. Try again tomorrow."]);

try {
    $rel = save_photo($_FILES['photo'] ?? []);
} catch (RuntimeException $e) {
    json_out(['ok' => false, 'error' => $e->getMessage()]);
}
q("INSERT INTO submissions (student_id, question_id, photo_path, status) VALUES (?, ?, ?, 'marking')", [$user['id'], $qid, $rel]);
$id = (int)db()->lastInsertId();
extend_time(180);
session_write_close();
ignore_user_abort(true);
mark_submission($id);
json_out(['ok' => true]);

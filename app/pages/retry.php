<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('home');
csrf_check();
$s = q('SELECT id, student_id, question_id, status FROM submissions WHERE id = ?', [(int)($_POST['id'] ?? 0)])->fetch() ?: not_found();
if ($user['role'] === 'student' && $s['student_id'] !== $user['id']) not_found();
if (in_array($s['status'], ['failed', 'marking'], true)) {
    extend_time(180);
    session_write_close();
    ignore_user_abort(true);
    mark_submission($s['id']);
}
$user['role'] === 'tutor' ? redirect('t_review', ['id' => $s['id']]) : redirect('question', ['id' => $s['question_id']]);

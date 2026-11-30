<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';

// page => required role (null = public)
const PAGES = [
    'login' => null, 'logout' => 'any', 'retry' => 'any',
    'chapters' => 'student', 'submodules' => 'student', 'questions' => 'student',
    'question' => 'student', 'submit' => 'student', 'history' => 'student',
    't_dashboard' => 'tutor', 't_student' => 'tutor', 't_review' => 'tutor', 't_students' => 'tutor',
    't_questions' => 'tutor', 't_settings' => 'tutor', 't_backup' => 'tutor',
];

$page = (string)($_GET['page'] ?? 'home');
if ($page === 'home') {
    $u = current_user();
    redirect(!$u ? 'login' : ($u['role'] === 'tutor' ? 't_dashboard' : 'chapters'));
}
if (!array_key_exists($page, PAGES) || !is_file(APP . "/pages/$page.php")) not_found();
$user = PAGES[$page] === null ? current_user() : require_login(PAGES[$page]);
require APP . "/pages/$page.php";

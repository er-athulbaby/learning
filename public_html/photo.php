<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
$user = require_login('any');
$s = q('SELECT student_id, photo_path FROM submissions WHERE id = ?', [(int)($_GET['id'] ?? 0)])->fetch();
if (!$s || ($user['role'] !== 'tutor' && $s['student_id'] !== $user['id'])) not_found();
$path = UPLOADS . '/' . $s['photo_path'];
if (!is_file($path)) not_found();
header('Content-Type: image/jpeg');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
readfile($path);

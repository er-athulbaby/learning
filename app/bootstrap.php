<?php
declare(strict_types=1);

const APP = __DIR__;
if (!is_file(APP . '/config.php')) {
    header('Location: install.php');
    exit;
}
require APP . '/../vendor/autoload.php';
foreach (['helpers', 'db', 'auth', 'scores', 'marking', 'photos', 'views', 'ai/ai', 'ai/claude', 'ai/openai', 'ai/gemini', 'ai/mark'] as $f) {
    if (is_file(APP . "/$f.php")) require APP . "/$f.php";
}
define('UPLOADS', config()['uploads_dir']);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

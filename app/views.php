<?php
declare(strict_types=1);

function layout_start(string $title): void
{
    $u = current_user();
    $links = !$u ? [] : ($u['role'] === 'tutor'
        ? ['t_dashboard' => 'Dashboard', 't_review' => 'Review', 't_students' => 'Students', 't_questions' => 'Questions', 't_settings' => 'Settings']
        : ['chapters' => 'Chapters', 'history' => 'My answers']);
    ?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · Maths 10</title><link rel="stylesheet" href="assets/app.css"></head>
<body><header><a class="brand" href="index.php">Maths 10</a>
<?php if ($u): ?><nav>
<?php foreach ($links as $p => $label): ?><a href="index.php?page=<?= $p ?>"><?= $label ?></a><?php endforeach ?>
<form method="post" action="index.php?page=logout"><?= csrf_field() ?><button class="link">Log out</button></form>
</nav><?php endif ?></header>
<main><h1><?= e($title) ?></h1>
<?php
}

function layout_end(): void
{
    echo '</main><script src="assets/app.js"></script></body></html>';
}

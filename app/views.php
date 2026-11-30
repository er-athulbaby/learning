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

function progress_text(?array $avg, int $total): string
{
    $done = $avg['count'] ?? 0;
    return $done ? "$done/$total done · " . fmt($avg['avg']) . '%' : "0/$total done";
}

function status_label(array $s): string
{
    return match ($s['status']) {
        'marked' => fmt(effective_score($s)) . ' marks',
        'marking' => 'Marking…',
        'unreadable' => 'Photo unreadable',
        default => 'Not marked',
    };
}

function retry_form(int $id): string
{
    return '<form method="post" action="index.php?page=retry">' . csrf_field()
        . '<input type="hidden" name="id" value="' . $id . '"><button>Try marking again</button></form>';
}

function render_result(array $s, bool $forTutor = false): void
{
    if ($s['status'] === 'marking') {
        // A PHP time-out mid-call can leave a row stuck here, so retry is offered.
        echo '<p class="small">Marking in progress… refresh in a moment. If this stays for more than 5 minutes, try again:</p>' . retry_form((int)$s['id']);
        return;
    }
    if ($s['status'] === 'unreadable') {
        echo '<p class="warn">The photo could not be read. Take a clear, well-lit photo of your full working and submit again.</p>';
        return;
    }
    if ($s['status'] === 'failed') {
        echo '<p class="warn">Marking did not finish. Your photo is saved.</p>' . retry_form((int)$s['id']);
        if ($forTutor && $s['ai_error']) echo '<p class="small">Error: ' . e($s['ai_error']) . '</p>';
        return;
    }
    $r = json_decode($s['ai_result'], true);
    $steps = $s['tutor_steps'] !== null ? json_decode($s['tutor_steps'], true) : $r['steps'];
    echo '<p class="score">' . fmt(effective_score($s)) . ' / ' . fmt($r['max_total']) . '</p>';
    if ($s['tutor_score'] !== null) echo '<p class="badge">✓ Checked by your tutor</p>';
    echo '<div class="table-wrap"><table><tr><th>Step</th><th>Marks</th><th>Comment</th></tr>';
    foreach ($steps as $st) {
        echo '<tr><td>' . e($st['step']) . '</td><td>' . fmt($st['awarded']) . '/' . fmt($st['max']) . '</td><td>' . e($st['comment']) . '</td></tr>';
    }
    echo '</table></div>';
    if ($s['tutor_note']) echo '<p class="tutor-note"><strong>Tutor:</strong> ' . nl2br(e($s['tutor_note'])) . '</p>';
    echo '<p>' . e($r['feedback']) . '</p>';
    if ($r['hint'] !== '') echo '<p class="hint"><strong>Hint:</strong> ' . e($r['hint']) . '</p>';
    if ($forTutor) echo '<p class="small">Mistake type: ' . e($r['mistake_type']) . ' · Weak topic: ' . e($r['weak_topic'] ?: '–') . ' · ' . e($s['ai_provider'] . ' / ' . $s['ai_model']) . '</p>';
}

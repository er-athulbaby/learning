<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $c = config();
        $pdo = new PDO($c['db_dsn'], $c['db_user'], $c['db_pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec('SET time_zone = ' . $pdo->quote($c['timezone']));
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function setting(string $k, ?string $default = null): ?string
{
    $v = q('SELECT v FROM settings WHERE k = ?', [$k])->fetchColumn();
    return $v === false ? $default : $v;
}

function set_setting(string $k, string $v): void
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
}

/** Rows for scores.php, oldest first. */
function submission_rows(?int $studentId = null): array
{
    $sql = 'SELECT sub.id, sub.student_id, sub.question_id, sub.status, sub.ai_score, sub.tutor_score,
                   q.max_marks, q.submodule_id, sm.chapter_id
            FROM submissions sub
            JOIN questions q ON q.id = sub.question_id
            JOIN submodules sm ON sm.id = q.submodule_id';
    return $studentId === null
        ? q("$sql ORDER BY sub.id")->fetchAll()
        : q("$sql WHERE sub.student_id = ? ORDER BY sub.id", [$studentId])->fetchAll();
}

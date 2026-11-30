<?php
declare(strict_types=1);

function config(): array
{
    static $c = null;
    return $c ??= require APP . '/config.php';
}

function e(string|int|float|null $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** 2.0 → "2", 2.5 → "2.5", null → "–" */
function fmt(float|int|string|null $n): string
{
    return $n === null ? '–' : rtrim(rtrim(number_format((float)$n, 1, '.', ''), '0'), '.');
}

function redirect(string $page, array $query = []): never
{
    header('Location: index.php?' . http_build_query(['page' => $page] + $query));
    exit;
}

function json_out(array $data): never
{
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function not_found(): never
{
    http_response_code(404);
    exit('Not found.');
}

function extend_time(int $s): void
{
    if (function_exists('set_time_limit')) @set_time_limit($s);
}

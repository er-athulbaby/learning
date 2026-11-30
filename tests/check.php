<?php
declare(strict_types=1);
// Run: php tests/check.php   (exit code 1 on any failure)
require __DIR__ . '/../app/scores.php';
require __DIR__ . '/../app/marking.php';

$failures = 0;
function check(string $name, bool $ok): void
{
    global $failures;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . "\n";
    if (!$ok) $failures++;
}
function throws(callable $f): bool
{
    try { $f(); return false; } catch (InvalidArgumentException) { return true; }
}

foreach (glob(__DIR__ . '/*_test.php') as $file) require $file;

echo $failures ? "\n$failures failed\n" : "\nAll passed\n";
exit($failures ? 1 : 0);

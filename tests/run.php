<?php
// Run with: php tests/run.php
$failed = 0;
$checks = 0;
function check(string $name, mixed $expected, mixed $actual): void
{
    global $failed, $checks;
    $checks++;
    $same = is_float($actual) && $expected !== null ? abs($expected - $actual) < 0.005 : $expected === $actual;
    if (!$same) {
        $failed++;
        echo "FAIL $name: expected ", var_export($expected, true), ', got ', var_export($actual, true), "\n";
    }
}

require __DIR__ . '/calculation.php';
require __DIR__ . '/page.php';

echo $failed ? "$failed of $checks checks failed\n" : "All tests passed ($checks checks)\n";
exit($failed ? 1 : 0);

<?php
// Run with: php tests/run.php
require __DIR__ . '/../tax.php';

$failed = 0;
function check(string $name, mixed $expected, mixed $actual): void
{
    global $failed;
    $same = is_float($actual) && $expected !== null ? abs($expected - $actual) < 0.005 : $expected === $actual;
    if (!$same) {
        $failed++;
        echo "FAIL $name: expected ", var_export($expected, true), ', got ', var_export($actual, true), "\n";
    }
}

$assignment = [[0, 0], [6000, 0], [6000.50, 0.085], [6001, 0.17], [20000, 2380], [20000.50, 2380.15],
    [50000, 11380], [50000.75, 11380.315], [60000, 15580], [60000.50, 15580.235], [75000, 22630]];
foreach ($assignment as [$income, $tax]) {
    check("assignment $income", $tax, tax_assignment_table($income));
}

$current = [[0, 0], [18200, 0], [18200.50, 0.075], [45000, 4020], [135000, 31020], [190000, 51370], [200000, 55870]];
foreach ($current as [$income, $tax]) {
    check("2026-27 $income", $tax, tax_2026_27($income));
}

// The working shown on the page must add up to the tax due.
foreach ([0, 6000.50, 18200.50, 47000, 75000, 250000] as $income) {
    check("breakdown assignment $income", tax_assignment_table($income), (float) array_sum(array_column(tax_breakdown($income, 'assignment'), 'tax')));
    check("breakdown 2026-27 $income", tax_2026_27($income), (float) array_sum(array_column(tax_breakdown($income, '2026-27'), 'tax')));
}

check('levy', 1500.0, medicare_levy(75000));
foreach ([[0, 0], [18199, 0], [18200, 15], [75000, 30], [190000, 45], [999999, 45]] as [$income, $rate]) {
    check("marginal rate $income", $rate, marginal_rate($income, '2026-27'));
}

$amounts = [['75000', 75000], ['75,000', 75000], ['$1,234,567.89', 1234567.89], [' 0 ', 0], ['', null], ['abc', null],
    ['-1', null], ['1,5', null], ['75,00', null], ['1e5', null], ['1.234', null], [['1'], null], [null, null]];
foreach ($amounts as [$text, $value]) {
    check('amount ' . json_encode($text), $value, parse_amount($text));
}

echo $failed ? "$failed failed\n" : "All tests passed\n";
exit($failed ? 1 : 0);

<?php
// Tests of the maths and of reading amounts. Loaded by run.php.
require_once __DIR__ . '/../src/input.php';
require_once __DIR__ . '/original_rates.php';

// The tests are written in dollars. These turn them into what the calculator uses and back.
$cents = fn (int|float $dollars): int => (int) round($dollars * 100);
$bracket_tax = fn (int|float $income, string $rates): float => bracket_tax($cents($income), $rates) / 100000;
$offset_for = fn (int|float $income, string $rates): float => low_income_offset($cents($income), $rates) / 100000;

$assignment = [[0, 0], [6000, 0], [6000.50, 0.085], [6001, 0.17], [20000, 2380], [20000.50, 2380.15],
    [50000, 11380], [50000.75, 11380.315], [60000, 15580], [60000.50, 15580.235], [75000, 22630]];
foreach ($assignment as [$income, $tax]) {
    check("assignment $income", $tax, $bracket_tax($income, 'assignment'));
}
$current = [[0, 0], [18200, 0], [18200.50, 0.075], [45000, 4020], [135000, 31020], [190000, 51370], [200000, 55870]];
foreach ($current as [$income, $tax]) {
    check("2026-27 $income", $tax, $bracket_tax($income, '2026-27'));
}

// The rate table and the original if-else code must agree everywhere.
for ($income = 0; $income <= 250000; $income += 97.31) {
    check("original assignment code $income", tax_assignment_table($income), $bracket_tax($income, 'assignment'));
    check("original 2026-27 code $income", tax_2026_27($income), $bracket_tax($income, '2026-27'));
}

foreach (RATES as $name => $rates) {
    $previous = 0;
    foreach ($rates['brackets'] as [$from, $to]) {
        check("$name bracket starts where the last one ends", $previous, $from);
        $previous = $to;
    }
    check("$name last bracket has no limit", null, $previous);
}

$offsets = [[0, 700], [37500, 700], [40000, 575], [45000, 325], [50000, 250], [66666, 0.01], [66667, 0], [90000, 0]];
foreach ($offsets as [$income, $offset]) {
    check("offset $income", $offset, $offset_for($income, '2026-27'));
}
check('no offset on old rates', 0.0, $offset_for(20000, 'assignment'));

// [gross, deductions, rates, levy, tax due]
$totals = [[20000, 0, '2026-27', false, 0], [22866, 0, '2026-27', false, 0], [25000, 0, '2026-27', false, 320],
    [50000, 0, '2026-27', false, 5270], [85000, 0, '2026-27', false, 16020], [85000, 0, '2026-27', true, 17720],
    [80000, 5000, '2026-27', false, 13020], [1000, 5000, '2026-27', true, 0], [85000, 0, 'assignment', true, 27330]];
foreach ($totals as [$gross, $deductions, $rates, $levy, $tax]) {
    $result = calculate_tax($cents($gross), $cents($deductions), $rates, $levy);
    check("total $gross less $deductions, $rates" . ($levy ? ' with levy' : ''), $cents($tax), $result['tax_due']);
    check("total $gross adds up", $cents($gross), $result['tax_due'] + $result['left_after_tax']);
}
check('levy warning on a low income', true, calculate_tax(35013 * 100, 0, '2026-27', true)['levy_may_be_less']);
check('no levy warning above the limit', false, calculate_tax(35014 * 100, 0, '2026-27', true)['levy_may_be_less']);
check('no levy warning without the levy', false, calculate_tax(20000 * 100, 0, '2026-27', false)['levy_may_be_less']);

// The rate on the next dollar must match the real change in tax.
foreach ([0, 10000, 18200, 20000, 24000, 37500, 40000, 45000, 60000, 70000, 135000, 190000, 300000] as $income) {
    $after_offset = fn (int|float $x): float => max(0, $bracket_tax($x, '2026-27') - $offset_for($x, '2026-27'));
    check("next dollar $income", (float) round(($after_offset($income + 1) - $after_offset($income)) * 100, 2), (float) marginal_rate($cents($income), '2026-27'));
}
check('next dollar with levy', 32, marginal_rate(7500000, '2026-27', true));
check('next dollar on old rates', 47, marginal_rate(7500000, 'assignment', true));

check('rates on their last day', false, rates_expired('2026-27', new DateTimeImmutable('2027-06-30 23:00')));
check('rates after their last day', true, rates_expired('2026-27', new DateTimeImmutable('2027-07-01')));
check('historical rates do not expire', false, rates_expired('assignment', new DateTimeImmutable('2030-01-01')));

$amounts = [['75000', 75000], ['75,000', 75000], ['$1,234,567.89', 1234567.89], [' 0 ', 0], ['75 000', 75000],
    ["75\u{A0}000.50", 75000.50], ['$ 75 000', 75000], ['75k', 75000], ['75.5K', 75500], ['$75 k', 75000],
    ['', null], ['abc', null], ['-1', null], ['1,5', null], ['75,00', null], ['75 00', null], ['1 234,567', null],
    ['1e5', null], ['1.234', null], ['k', null], ['75kk', null], ['75,000k', null], [['1'], null], [null, null]];
foreach ($amounts as [$text, $value]) {
    check('amount ' . json_encode($text), $value === null ? null : $cents($value), parse_amount($text));
}

// Half cents that decimal numbers put 1 cent out. [income in cents, levy, tax due in cents]
foreach ([[27628830, true, 9572551], [1820010, false, 0], [13500050, false, 3102019]] as [$income, $levy, $tax]) {
    check("exact cents $income", $tax, calculate_tax($income, 0, '2026-27', $levy)['tax_due']);
}

// The same sums done another way: a base amount per bracket, all in whole numbers.
// [from in dollars, tax at that income in dollars, ten times the rate]
$bases = [[190000, 51370, 450], [135000, 31020, 370], [45000, 4020, 300], [18200, 0, 150], [0, 0, 0]];
$wrong = 0;
for ($income = 1; $income <= 30000000; $income += 1009) {
    foreach ($bases as [$from, $base, $rate]) {
        if ($income >= $from * 100) {
            break;
        }
    }
    $tax = $base * 100 + intdiv(($income - $from * 100) * $rate + 500, 1000);
    $offset = $income <= 3750000 ? 70000000 : ($income <= 4500000 ? 70000000 - ($income - 3750000) * 50 : 32500000 - ($income - 4500000) * 15);
    $expected = $tax - min($tax, intdiv(max(0, $offset) + 500, 1000)) + intdiv($income * 2 + 50, 100);
    $wrong += calculate_tax($income, 0, '2026-27', true)['tax_due'] === $expected ? 0 : 1;
}
check('every income is right to the cent', 0, $wrong);

check('pay period rounds a half cent up', 13, per_period(150, 12));
// The largest income that can be typed must not overflow into a decimal number.
check('largest income', true, is_int(calculate_tax(parse_amount('999999999999.99') * 52, 0, '2026-27', true)['tax_due']));

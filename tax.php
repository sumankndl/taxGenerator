<?php
// Tax calculation functions, kept apart from the page so they can be tested.

// Rates from Tax_table.docx (Table 1. Resident tax rates).
function tax_assignment_table(float $taxable_income): float
{
    if ($taxable_income <= 6000) {
        return 0;
    } elseif ($taxable_income <= 20000) {
        return ($taxable_income - 6000) * 0.17;
    } elseif ($taxable_income <= 50000) {
        return (($taxable_income - 20000) * 0.30) + 2380;
    } elseif ($taxable_income <= 60000) {
        return (($taxable_income - 50000) * 0.42) + 11380;
    } else {
        return (($taxable_income - 60000) * 0.47) + 15580;
    }
}

// Australian resident rates for 1 July 2026 to 30 June 2027.
// Excludes the Medicare levy and tax offsets.
function tax_2026_27(float $taxable_income): float
{
    if ($taxable_income <= 18200) {
        return 0;
    } elseif ($taxable_income <= 45000) {
        return ($taxable_income - 18200) * 0.15;
    } elseif ($taxable_income <= 135000) {
        return (($taxable_income - 45000) * 0.30) + 4020;
    } elseif ($taxable_income <= 190000) {
        return (($taxable_income - 135000) * 0.37) + 31020;
    } else {
        return (($taxable_income - 190000) * 0.45) + 51370;
    }
}

// Turns form text such as "75,000" or "$75,000.50" into a number.
// Returns null when the text is not a valid, non-negative amount.
function parse_amount(mixed $text): ?float
{
    if (!is_string($text)) {
        return null;
    }
    $text = ltrim(trim($text), '$');
    if (!preg_match('/^(\d{1,12}|\d{1,3}(,\d{3}){1,3})(\.\d{1,2})?$/D', $text)) {
        return null;
    }
    return (float) str_replace(',', '', $text);
}

// The brackets behind the two functions above, for showing the working: [from, to, rate].
const TAX_BRACKETS = [
    'assignment' => [[0, 6000, 0], [6000, 20000, 17], [20000, 50000, 30], [50000, 60000, 42], [60000, null, 47]],
    '2026-27' => [[0, 18200, 0], [18200, 45000, 15], [45000, 135000, 30], [135000, 190000, 37], [190000, null, 45]],
];

// Splits taxable income across the brackets. Each row has the income taxed in
// that bracket, the tax on it, and how full the bracket is as a percentage.
function tax_breakdown(float $taxable_income, string $rates): array
{
    $rows = [];
    foreach (TAX_BRACKETS[$rates] as [$from, $to, $rate]) {
        $amount = max(0, min($taxable_income, $to ?? $taxable_income) - $from);
        $rows[] = [
            'range' => $to === null ? 'Over $' . number_format($from) : '$' . number_format($from) . ' to $' . number_format($to),
            'rate' => $rate,
            'amount' => $amount,
            'tax' => $amount * $rate / 100,
            'fill' => $to === null ? ($amount > 0 ? 100 : 0) : round($amount / ($to - $from) * 100, 1),
        ];
    }
    return $rows;
}

// How many times a year each pay period happens.
const PAY_PERIODS = ['year' => 1, 'month' => 12, 'fortnight' => 26, 'week' => 52];

// The full 2% levy. People on low incomes can pay less; that reduction is not worked out here.
function medicare_levy(float $taxable_income): float
{
    return $taxable_income * 0.02;
}

// The rate on the next dollar earned, as a percentage.
function marginal_rate(float $taxable_income, string $rates): int
{
    foreach (TAX_BRACKETS[$rates] as [$from, $to, $rate]) {
        if ($to === null || $taxable_income < $to) {
            return $rate;
        }
    }
}

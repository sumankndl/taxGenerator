<?php
// Tax calculation, kept apart from the page so it can be tested.
require_once __DIR__ . '/rates.php';

// How many times a year each pay period happens.
const PAY_PERIODS = ['year' => 1, 'month' => 12, 'fortnight' => 26, 'week' => 52];

// Splits taxable income across the brackets. Each row has the income taxed in
// that bracket, the tax on it, and how full the bracket is as a percentage.
function tax_breakdown(float $taxable_income, string $rates): array
{
    $rows = [];
    foreach (RATES[$rates]['brackets'] as [$from, $to, $rate]) {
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

// Tax from the brackets alone, before any offset or levy.
function bracket_tax(float $taxable_income, string $rates): float
{
    return (float) array_sum(array_column(tax_breakdown($taxable_income, $rates), 'tax'));
}

// The low income tax offset a person can claim, before limiting it to the tax they owe.
function low_income_offset(float $taxable_income, string $rates): float
{
    $offset = RATES[$rates]['offset'];
    if ($offset === null) {
        return 0;
    }
    $amount = $offset['max'];
    foreach ($offset['tapers'] as [$from, $start, $cents]) {
        if ($taxable_income > $from) {
            $amount = $start - ($taxable_income - $from) * $cents / 100;
        }
    }
    return max(0, $amount);
}

// The rate on the next dollar earned, as a percentage. It includes the offset
// shrinking as income rises, which costs more than the bracket rate alone.
function marginal_rate(float $taxable_income, string $rates, bool $with_levy = false): float
{
    $levy = $with_levy ? RATES[$rates]['levy']['rate'] ?? 0 : 0;
    $offset = low_income_offset($taxable_income, $rates);
    $tax = bracket_tax($taxable_income, $rates);
    if ($offset > 0 && $tax < $offset) {
        return $levy;
    }

    $rate = 0;
    foreach (RATES[$rates]['brackets'] as [$from, , $bracket_rate]) {
        if ($taxable_income >= $from) {
            $rate = $bracket_rate;
        }
    }
    $taper = 0;
    if ($offset > 0) {
        foreach (RATES[$rates]['offset']['tapers'] as [$from, , $cents]) {
            if ($taxable_income >= $from) {
                $taper = $cents;
            }
        }
    }
    return $rate + $taper + $levy;
}

// Works out everything the page shows, in yearly amounts.
function calculate_tax(float $gross_income, float $deductions, string $rates, bool $add_levy): array
{
    // Deductions cannot take taxable income below zero.
    $taxable_income = max(0, $gross_income - $deductions);
    $levy_rules = $add_levy ? RATES[$rates]['levy'] : null;

    // Each line is rounded to the cent, so the lines shown add up to the total.
    $bracket_tax = round(bracket_tax($taxable_income, $rates), 2);
    // The offset can bring income tax down to zero, but it is never paid out.
    $offset = min($bracket_tax, round(low_income_offset($taxable_income, $rates), 2));
    $levy = $levy_rules ? round($taxable_income * $levy_rules['rate'] / 100, 2) : 0;
    $tax_due = $bracket_tax - $offset + $levy;

    return [
        'gross_income' => $gross_income,
        'deductions' => $deductions,
        'taxable_income' => $taxable_income,
        'bracket_tax' => $bracket_tax,
        'offset' => $offset,
        'levy' => $levy,
        'tax_due' => $tax_due,
        'left_after_tax' => $gross_income - $tax_due,
        'average_rate' => $gross_income > 0 ? $tax_due / $gross_income * 100 : 0,
        'marginal_rate' => marginal_rate($taxable_income, $rates, $levy_rules !== null),
        // True when the full levy is probably too much for this income.
        'levy_may_be_less' => $levy > 0 && $taxable_income <= $levy_rules['reduced_up_to'],
    ];
}

// True once the income year the rates belong to is over.
function rates_expired(string $rates, DateTimeInterface $today): bool
{
    $ends = RATES[$rates]['ends'];
    return $ends !== null && $today->format('Y-m-d') > $ends;
}

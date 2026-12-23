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

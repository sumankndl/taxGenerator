<?php
// Reading and checking what was typed into the form.
require_once __DIR__ . '/tax.php';

// Turns form text such as "75,000", "$75 000.50" or "75k" into whole cents.
// Returns null when the text is not a valid, non-negative amount.
function parse_amount(mixed $text): ?int
{
    if (!is_string($text)) {
        return null;
    }
    // Copied amounts can contain non-breaking spaces.
    $text = trim(str_replace("\u{A0}", ' ', $text));
    $text = ltrim(ltrim($text, '$'));

    // "75k" and "75.5k" mean thousands.
    if (preg_match('/^(\d{1,9})(?:\.(\d{1,3}))? ?k$/Di', $text, $match)) {
        return ((int) $match[1] * 1000 + (int) str_pad($match[2] ?? '', 3, '0')) * 100;
    }
    if (!preg_match('/^(\d{1,12}|\d{1,3}(?:,\d{3}){1,3}|\d{1,3}(?: \d{3}){1,3})(?:\.(\d{1,2}))?$/D', $text, $match)) {
        return null;
    }
    return (int) str_replace([',', ' '], '', $match[1]) * 100 + (int) str_pad($match[2] ?? '', 2, '0');
}

// The form as it looks before anything is typed.
function empty_form(): array
{
    return ['gross_income' => '', 'deductions' => '', 'rates' => DEFAULT_RATES, 'period' => 'year', 'levy' => false];
}

// Reads a submitted form. Returns [form values to show again, errors by field, yearly amounts in cents].
function read_form(array $post): array
{
    $form = empty_form();
    $errors = [];

    foreach (['gross_income', 'deductions'] as $field) {
        $form[$field] = is_string($post[$field] ?? null) ? trim($post[$field]) : '';
    }
    $form['levy'] = isset($post['levy']);

    $gross_income = parse_amount($form['gross_income']);
    if ($gross_income === null) {
        $errors['gross_income'] = 'Enter an amount of zero or more, such as 75,000 or 75k.';
    }
    $deductions = $form['deductions'] === '' ? 0 : parse_amount($form['deductions']);
    if ($deductions === null || !is_string($post['deductions'] ?? '')) {
        $errors['deductions'] = 'Enter an amount of zero or more, or leave this blank.';
    }

    $period = $post['period'] ?? $form['period'];
    if (is_string($period) && isset(PAY_PERIODS[$period])) {
        $form['period'] = $period;
    } else {
        $errors['gross_income'] ??= 'Choose one of the listed pay periods.';
    }
    $rates = $post['rates'] ?? $form['rates'];
    if (is_string($rates) && isset(RATES[$rates])) {
        $form['rates'] = $rates;
    } else {
        $errors['rates'] = 'Choose one of the listed tax rates.';
    }

    $amounts = $errors ? null : ['gross_income' => $gross_income * PAY_PERIODS[$form['period']], 'deductions' => $deductions];
    return [$form, $errors, $amounts];
}

<?php
#Created by: Suman Kandel on 05/10/2021
require __DIR__ . '/tax.php';

$rates_labels = ['assignment' => 'Assignment table', '2026-27' => '2026-27 resident rates'];

// Form values, kept so the form can be shown again as it was filled in.
$gross_income_text = '';
$deductions_text = '';
$rates = 'assignment';
$period = 'year';
$add_levy = false;
$errors = [];
$has_result = false;
$taxable_income = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the data from the form.
    $gross_income_text = is_string($_POST['gross_income'] ?? null) ? trim($_POST['gross_income']) : '';
    $deductions_text = is_string($_POST['deductions'] ?? '') ? trim($_POST['deductions'] ?? '') : 'invalid';
    $rates = $_POST['rates'] ?? 'assignment';

    $period = $_POST['period'] ?? 'year';
    $add_levy = isset($_POST['levy']);

    $gross_income = parse_amount($gross_income_text);
    $deductions = $deductions_text === '' ? 0.0 : parse_amount($deductions_text);

    if ($gross_income === null) {
        $errors['gross_income'] = 'Enter an amount of zero or more, such as 75,000.';
    }
    if ($deductions === null) {
        $errors['deductions'] = 'Enter an amount of zero or more, or leave this blank.';
    }
    if (!is_string($rates) || !isset($rates_labels[$rates])) {
        $errors['rates'] = 'Choose one of the listed tax rates.';
        $rates = 'assignment';
    }
    if (!is_string($period) || !isset(PAY_PERIODS[$period])) {
        $errors['gross_income'] = 'Choose one of the listed pay periods.';
        $period = 'year';
    }

    if ($errors) {
        http_response_code(422);
    } else {
        $has_result = true;

        // Work in yearly amounts.
        $gross_income *= PAY_PERIODS[$period];

        #Calculate taxable income. Deductions cannot take it below zero.
        $taxable_income = max(0, $gross_income - $deductions);
        $tax_due = $rates === '2026-27' ? tax_2026_27($taxable_income) : tax_assignment_table($taxable_income);

        // The 2% levy belongs with the current rates, not the old assignment table.
        $income_tax = $tax_due;
        $levy = $add_levy && $rates === '2026-27' ? medicare_levy($taxable_income) : 0;
        $tax_due = $income_tax + $levy;
        $left_after_tax = $gross_income - $tax_due;
        $average_rate = $gross_income > 0 ? $tax_due / $gross_income * 100 : 0;

        // Apply currency formatting to the dollar.
        $gross_income_formatted = "$".number_format($gross_income, 2);
        $deductions_formatted = "$".number_format($deductions, 2);
        $taxable_income_formatted = "$".number_format($taxable_income, 2);
        $tax_due_formatted = "$".number_format($tax_due, 2);

        // Without a time zone PHP uses UTC, which shows yesterday's date on Australian mornings.
        date_default_timezone_set('Australia/Melbourne');
        $date = date('d/m/y'). ".";

        // Text for the Copy button. The first line is also read out when the result changes.
        $summary = implode("\n", [
            "Tax due: $tax_due_formatted",
            "Gross income: $gross_income_formatted a year",
            "Deductions: $deductions_formatted",
            "Taxable income: $taxable_income_formatted",
            'Left after tax: $' . number_format($left_after_tax, 2) . ' a year',
            'Rates: ' . $rates_labels[$rates] . ($levy > 0 ? ' with 2% Medicare levy' : ''),
        ]);
    }
}

$first_error = array_key_first($errors);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#09090b">
    <meta name="description" content="Work out Australian income tax and see how much falls in each bracket.">
    <title>Tax Payable Calculator</title>
    <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon-32x32.png">
    <link rel="apple-touch-icon" href="assets/apple-touch-icon.png">
    <link rel="stylesheet" type="text/css" href="main.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <a class="brand" href="https://sumankandel.com" aria-label="Suman Kandel, main website">
                <img src="assets/sumanos-logo.webp" alt="" width="30" height="36">
            </a>
        </div>
    </header>

    <main class="container">
        <h1>Tax Payable Calculator</h1>
        <p class="intro">Enter your income to see the tax due, what is left after tax, and how much falls in each bracket.</p>

        <div class="layout">
            <!--  Form for Tax Calculator. -->
            <form action="tax_generator.php" method="post">
                <div class="field<?php echo isset($errors['gross_income']) ? ' invalid' : ''; ?>">
                    <label for="gross_income">Gross income</label>
                    <div class="with-period">
                        <div class="money">
                            <span aria-hidden="true">$</span>
                            <input type="text" inputmode="decimal" autocomplete="off" id="gross_income" name="gross_income" required
                                   value="<?php echo htmlspecialchars($gross_income_text); ?>"<?php if (isset($errors['gross_income'])): ?> aria-invalid="true" aria-describedby="gross_income_error"<?php endif; ?><?php echo $first_error === 'gross_income' ? ' autofocus' : ''; ?>>
                        </div>
                        <select name="period" aria-label="Income is paid per">
<?php foreach (array_keys(PAY_PERIODS) as $value): ?>
                            <option value="<?php echo $value; ?>"<?php echo $period === $value ? ' selected' : ''; ?>>per <?php echo $value; ?></option>
<?php endforeach; ?>
                        </select>
                    </div>
<?php if (isset($errors['gross_income'])): ?>
                    <p class="error" id="gross_income_error"><?php echo $errors['gross_income']; ?></p>
<?php endif; ?>
                </div>

                <div class="field<?php echo isset($errors['deductions']) ? ' invalid' : ''; ?>">
                    <label for="deductions">Yearly deductions (optional)</label>
                    <div class="money">
                        <span aria-hidden="true">$</span>
                        <input type="text" inputmode="decimal" autocomplete="off" id="deductions" name="deductions"
                               value="<?php echo htmlspecialchars($deductions_text); ?>"<?php if (isset($errors['deductions'])): ?> aria-invalid="true" aria-describedby="deductions_error"<?php endif; ?><?php echo $first_error === 'deductions' ? ' autofocus' : ''; ?>>
                    </div>
<?php if (isset($errors['deductions'])): ?>
                    <p class="error" id="deductions_error"><?php echo $errors['deductions']; ?></p>
<?php endif; ?>
                </div>

                <fieldset class="field">
                    <legend>Tax rates</legend>
                    <div class="choices">
<?php foreach ($rates_labels as $value => $label): ?>
                        <label><input type="radio" name="rates" value="<?php echo $value; ?>"<?php echo $rates === $value ? ' checked' : ''; ?>> <?php echo $label; ?></label>
<?php endforeach; ?>
                    </div>
<?php if (isset($errors['rates'])): ?>
                    <p class="error"><?php echo $errors['rates']; ?></p>
<?php endif; ?>
                </fieldset>

                <div class="field">
                    <label class="check"><input type="checkbox" name="levy" value="1" aria-describedby="levy_hint"<?php echo $add_levy ? ' checked' : ''; ?>> Add 2% Medicare levy</label>
                    <p class="hint" id="levy_hint">Only used with 2026-27 rates. You may pay less on a low income.</p>
                </div>

                <div class="form-end">
                    <button type="submit" class="primary">Calculate tax</button>
                    <a class="secondary" href="index.php">Start again</a>
                </div>
                <p id="status" role="status"></p>
                <p id="announcer" class="sr-only" role="status"></p>
            </form>

            <section class="result" aria-labelledby="result_heading"<?php if ($has_result): ?> data-summary="<?php echo htmlspecialchars($summary); ?>"<?php endif; ?>>
<?php if ($has_result): ?>
                <!--  Displaying values. -->
                <h2 id="result_heading" tabindex="-1" autofocus>Tax due</h2>
                <p class="total"><?php echo $tax_due_formatted; ?></p>
                <dl class="figures">
                    <div><dt>Gross income</dt><dd><?php echo $gross_income_formatted; ?></dd></div>
                    <div><dt>Deductions</dt><dd><?php echo $deductions_formatted; ?></dd></div>
                    <div><dt>Taxable income</dt><dd><?php echo $taxable_income_formatted; ?></dd></div>
<?php if ($levy > 0): ?>
                    <div><dt>Income tax</dt><dd>$<?php echo number_format($income_tax, 2); ?></dd></div>
                    <div><dt>Medicare levy</dt><dd>$<?php echo number_format($levy, 2); ?></dd></div>
<?php endif; ?>
                    <div><dt>Share of income paid in tax</dt><dd><?php echo number_format($average_rate, 1); ?>%</dd></div>
                    <div><dt>Tax rate on your next dollar</dt><dd><?php echo marginal_rate($taxable_income, $rates) + ($levy > 0 ? 2 : 0); ?>%</dd></div>
                </dl>

                <table>
                    <caption>Left after tax</caption>
                    <thead>
                        <tr>
                            <th scope="col">Per</th>
                            <th scope="col" class="optional">Gross income</th>
                            <th scope="col">Tax</th>
                            <th scope="col">Left after tax</th>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach (PAY_PERIODS as $name => $times): ?>
                        <tr class="active">
                            <th scope="row"><?php echo ucfirst($name); ?></th>
                            <td class="optional">$<?php echo number_format($gross_income / $times, 2); ?></td>
                            <td>$<?php echo number_format($tax_due / $times, 2); ?></td>
                            <td>$<?php echo number_format($left_after_tax / $times, 2); ?></td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
<?php else: ?>
                <h2 id="result_heading">Tax due</h2>
                <p class="empty">Your result will appear here.</p>
<?php endif; ?>

                <table>
                    <caption><?php echo $rates_labels[$rates]; ?></caption>
                    <thead>
                        <tr>
                            <th scope="col">Taxable income</th>
                            <th scope="col">Rate</th>
<?php if ($has_result): ?>
                            <th scope="col" class="optional">Income taxed</th>
                            <th scope="col">Tax</th>
<?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach (tax_breakdown($taxable_income, $rates) as $row): ?>
                        <tr<?php echo $row['amount'] > 0 ? ' class="active"' : ''; ?>>
                            <th scope="row"><?php echo $row['range']; ?><span class="fill" aria-hidden="true"><i style="--fill: <?php echo $row['fill']; ?>%"></i></span></th>
                            <td><?php echo $row['rate']; ?>%</td>
<?php if ($has_result): ?>
                            <td class="optional">$<?php echo number_format($row['amount'], 2); ?></td>
                            <td>$<?php echo number_format($row['tax'], 2); ?></td>
<?php endif; ?>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>

<?php if ($rates === '2026-27'): ?>
                <p class="note"><?php echo $has_result && $levy > 0 ? 'Does not include tax offsets.' : 'Does not include the Medicare levy or tax offsets.'; ?></p>
<?php else: ?>
                <p class="note">These are old rates from the original assignment. Choose 2026-27 for current rates.</p>
<?php endif; ?>
<?php if ($has_result): ?>
                <p class="note">This calculation was done on <?php echo $date; ?></p>
                <div class="actions js-only">
                    <button type="button" class="secondary" data-copy>Copy result</button>
                    <button type="button" class="secondary" data-print>Print</button>
                </div>
<?php endif; ?>
            </section>
        </div>
    </main>

<?php
$footer = [
    'name' => 'Tax Payable Calculator',
    'tagline' => 'Australian income tax by bracket',
    'repository' => 'https://github.com/sumankndl/taxGenerator',
    'licence' => 'MIT License',
];
include __DIR__ . '/footer.php';
?>
</body>
</html>

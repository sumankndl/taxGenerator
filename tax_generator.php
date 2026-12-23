<?php
#Created by: Suman Kandel on 05/10/2021
require __DIR__ . '/tax.php';

$rates_labels = ['assignment' => 'Assignment table', '2026-27' => '2026-27 resident rates'];

// Form values, kept so the form can be shown again as it was filled in.
$gross_income_text = '';
$deductions_text = '';
$rates = 'assignment';
$errors = [];
$has_result = false;
$taxable_income = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the data from the form.
    $gross_income_text = is_string($_POST['gross_income'] ?? null) ? trim($_POST['gross_income']) : '';
    $deductions_text = is_string($_POST['deductions'] ?? '') ? trim($_POST['deductions'] ?? '') : 'invalid';
    $rates = $_POST['rates'] ?? 'assignment';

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

    if ($errors) {
        http_response_code(422);
    } else {
        $has_result = true;

        #Calculate taxable income. Deductions cannot take it below zero.
        $taxable_income = max(0, $gross_income - $deductions);
        $tax_due = $rates === '2026-27' ? tax_2026_27($taxable_income) : tax_assignment_table($taxable_income);

        // Apply currency formatting to the dollar.
        $gross_income_formatted = "$".number_format($gross_income, 2);
        $deductions_formatted = "$".number_format($deductions, 2);
        $taxable_income_formatted = "$".number_format($taxable_income, 2);
        $tax_due_formatted = "$".number_format($tax_due, 2);

        // Without a time zone PHP uses UTC, which shows yesterday's date on Australian mornings.
        date_default_timezone_set('Australia/Melbourne');
        $date = date('d/m/y'). ".";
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
        <a class="brand" href="https://sumankandel.com">
            <img src="assets/sumanos-logo.webp" alt="" width="30" height="36">
            Suman Kandel
        </a>
    </header>

    <main>
        <h1>Tax Payable Calculator</h1>
        <p class="intro">Enter your yearly income to see the tax due and how much falls in each bracket.</p>

        <div class="layout">
            <!--  Form for Tax Calculator. -->
            <form action="tax_generator.php" method="post">
                <div class="field<?php echo isset($errors['gross_income']) ? ' invalid' : ''; ?>">
                    <label for="gross_income">Gross income</label>
                    <div class="money">
                        <span aria-hidden="true">$</span>
                        <input type="text" inputmode="decimal" autocomplete="off" id="gross_income" name="gross_income" required
                               value="<?php echo htmlspecialchars($gross_income_text); ?>"<?php if (isset($errors['gross_income'])): ?> aria-invalid="true" aria-describedby="gross_income_error"<?php endif; ?><?php echo $first_error === 'gross_income' ? ' autofocus' : ''; ?>>
                    </div>
<?php if (isset($errors['gross_income'])): ?>
                    <p class="error" id="gross_income_error"><?php echo $errors['gross_income']; ?></p>
<?php endif; ?>
                </div>

                <div class="field<?php echo isset($errors['deductions']) ? ' invalid' : ''; ?>">
                    <label for="deductions">Deductions (optional)</label>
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

                <button type="submit">Calculate tax</button>
            </form>

            <section class="result" aria-labelledby="result_heading">
<?php if ($has_result): ?>
                <!--  Displaying values. -->
                <h2 id="result_heading" tabindex="-1" autofocus>Tax due</h2>
                <p class="total"><?php echo $tax_due_formatted; ?></p>
                <dl class="figures">
                    <div><dt>Gross income</dt><dd><?php echo $gross_income_formatted; ?></dd></div>
                    <div><dt>Deductions</dt><dd><?php echo $deductions_formatted; ?></dd></div>
                    <div><dt>Taxable income</dt><dd><?php echo $taxable_income_formatted; ?></dd></div>
                </dl>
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
                <p class="note">Does not include the Medicare levy or tax offsets.</p>
<?php else: ?>
                <p class="note">These are old rates from the original assignment. Choose 2026-27 for current rates.</p>
<?php endif; ?>
<?php if ($has_result): ?>
                <p class="note">This calculation was done on <?php echo $date; ?></p>
<?php endif; ?>
            </section>
        </div>
    </main>

    <footer class="site-footer">
        <span>Built by Suman Kandel</span>
        <a href="https://github.com/sumankndl/taxGenerator">Source on GitHub</a>
    </footer>
</body>
</html>

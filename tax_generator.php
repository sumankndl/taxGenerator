<?php 
#Created by: Suman Kandel on 05/10/2021
require __DIR__ . '/tax.php';

// Opened directly instead of through the form: go to the form.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html', true, 303);
    exit;
}

// Get the data from the form.
$gross_income = parse_amount($_POST['gross_income'] ?? null);
$deductions_text = $_POST['deductions'] ?? '';
$deductions = $deductions_text === '' ? 0.0 : parse_amount($deductions_text);
$rates = $_POST['rates'] ?? 'assignment';

$errors = [];
if ($gross_income === null) {
    $errors[] = 'Gross income must be an amount of zero or more, such as 75000 or 75,000.50.';
}
if ($deductions === null) {
    $errors[] = 'Deductions must be blank, or an amount of zero or more.';
}
if (!in_array($rates, ['assignment', '2026-27'], true)) {
    $errors[] = 'Choose one of the listed tax rates.';
}

if ($errors) {
    http_response_code(422);
} else {
    #Calculate taxable income. Deductions cannot take it below zero.
    $taxable_income = max(0, $gross_income - $deductions);

    if ($rates === '2026-27') {
        $tax_due = tax_2026_27($taxable_income);
        $rates_label = '2026-27 resident rates';
    } else {
        $tax_due = tax_assignment_table($taxable_income);
        $rates_label = 'Assignment table';
    }

    // Apply currency formatting to the dollar.
    $gross_income_formatted = "$".number_format($gross_income, 2);
    $deductions_formatted = "$".number_format($deductions, 2);
    $taxable_income_formatted = "$".number_format($taxable_income, 2);
    $tax_due_formatted = "$".number_format($tax_due, 2);

    // Without a time zone PHP uses UTC, which shows yesterday's date on Australian mornings.
    date_default_timezone_set('Australia/Melbourne');
    $date = date('d/m/y'). ".";
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Payable Calculator</title>
    <link rel="stylesheet" type="text/css" href="main.css">
</head>
<body>
    <main>
        <h1>Tax Payable Calculator</h1>

<?php if ($errors): ?>
        <ul class="errors">
<?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
<?php endforeach; ?>
        </ul>
<?php else: ?>
       <!--  Displaying values. -->
        <label>Tax rates:</label>
        <span><?php echo $rates_label; ?></span><br>

        <label>Gross income:</label>
        <span><?php echo $gross_income_formatted; ?></span><br>

        <label>Deductions:</label>
        <span><?php echo $deductions_formatted; ?></span><br>

        <label>Taxable income:</label>
        <span><?php echo $taxable_income_formatted; ?></span><br>

        <label>Tax due:</label>
        <span><?php echo $tax_due_formatted; ?></span><br>

        <p> This calculation was done on <?php echo $date; ?></p>
<?php endif; ?>
        <p><a href="index.html">New calculation</a></p>
    </main>
</body>
</html>
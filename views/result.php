<?php
$rates = RATES[$form['rates']];
$summary = '';
if ($result) {
    // Text for the Copy button. The first line is also read out when the result changes.
    $lines = [
        'Tax due: ' . money($result['tax_due']),
        'Gross income: ' . money($result['gross_income']) . ' a year',
        'Deductions: ' . money($result['deductions']),
        'Taxable income: ' . money($result['taxable_income']),
    ];
    if ($result['offset'] > 0) {
        $lines[] = 'Low income tax offset: ' . money($result['offset']);
    }
    if ($result['levy'] > 0) {
        $lines[] = 'Medicare levy: ' . money($result['levy']) . ($result['levy_may_be_less'] ? ' (full 2%, may be less)' : '');
    }
    $lines[] = 'Left after tax: ' . money($result['left_after_tax']) . ' a year';
    $lines[] = 'Rates: ' . $rates['label'];
    $summary = implode("\n", $lines);
}
?>
            <section class="result" aria-labelledby="result_heading"<?php if ($result): ?> data-summary="<?php echo htmlspecialchars($summary); ?>"<?php endif; ?>>
<?php if ($result): ?>
                <h2 id="result_heading" tabindex="-1" autofocus>Tax due</h2>
                <p class="total"><?php echo money($result['tax_due']); ?></p>
<?php if ($result['levy_may_be_less']): ?>
                <p class="warning">You may owe less than this, because it includes the full 2% levy of <?php echo money($result['levy']); ?>. In <?php echo $rates['levy']['levy_year']; ?>, single people paid no levy up to $<?php echo number_format($rates['levy']['none_up_to']); ?> and a reduced levy up to $<?php echo number_format($rates['levy']['reduced_up_to']); ?>. The <?php echo $form['rates']; ?> limits aren't in this calculator.</p>
<?php endif; ?>
<?php if (rates_expired($form['rates'], $today)): ?>
                <p class="warning">These rates ended on <?php echo date('j F Y', strtotime($rates['ends'])); ?>. Don't use them for income you earned after that.</p>
<?php endif; ?>
                <dl class="figures">
                    <div><dt>Gross income</dt><dd><?php echo money($result['gross_income']); ?></dd></div>
                    <div><dt>Deductions</dt><dd><?php echo money($result['deductions']); ?></dd></div>
                    <div><dt>Taxable income</dt><dd><?php echo money($result['taxable_income']); ?></dd></div>
<?php if ($result['offset'] > 0 || $result['levy'] > 0): ?>
                    <div><dt>Income tax</dt><dd><?php echo money($result['bracket_tax']); ?></dd></div>
<?php endif; ?>
<?php if ($result['offset'] > 0): ?>
                    <div><dt>Low income tax offset</dt><dd>−<?php echo money($result['offset']); ?></dd></div>
<?php endif; ?>
<?php if ($result['levy'] > 0): ?>
                    <div><dt>Medicare levy</dt><dd><?php echo money($result['levy']); ?></dd></div>
<?php endif; ?>
                    <div><dt>Share of income paid in tax</dt><dd><?php echo number_format($result['average_rate'], 1); ?>%</dd></div>
                    <div><dt>Tax rate on your next dollar</dt><dd><?php echo $result['marginal_rate']; ?>%</dd></div>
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
<?php
// Subtracting the rounded amounts makes every row add up to the cent.
$gross = per_period($result['gross_income'], $times);
$tax = per_period($result['tax_due'], $times);
?>
                        <tr class="active">
                            <th scope="row"><?php echo ucfirst($name); ?></th>
                            <td class="optional"><?php echo money($gross); ?></td>
                            <td><?php echo money($tax); ?></td>
                            <td><?php echo money($gross - $tax); ?></td>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>
<?php else: ?>
                <h2 id="result_heading">Tax due</h2>
                <p class="empty">Your result will appear here.</p>
<?php endif; ?>

                <table>
                    <caption><?php echo $rates['label']; ?></caption>
                    <thead>
                        <tr>
                            <th scope="col">Taxable income</th>
                            <th scope="col">Rate</th>
<?php if ($result): ?>
                            <th scope="col" class="optional">Income taxed</th>
                            <th scope="col">Tax</th>
<?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
<?php foreach (tax_breakdown($result['taxable_income'] ?? 0, $form['rates']) as $row): ?>
                        <tr<?php echo $row['amount'] > 0 ? ' class="active"' : ''; ?>>
                            <th scope="row"><?php echo $row['range']; ?><span class="fill" aria-hidden="true"><i style="--fill: <?php echo $row['fill']; ?>%"></i></span></th>
                            <td><?php echo $row['rate']; ?>%</td>
<?php if ($result): ?>
                            <td class="optional"><?php echo money($row['amount']); ?></td>
                            <td><?php echo money(to_cents($row['tax'])); ?></td>
<?php endif; ?>
                        </tr>
<?php endforeach; ?>
                    </tbody>
                </table>

<?php if ($form['rates'] === 'assignment'): ?>
                <p class="note">These are the old rates from the original class assignment. They don't apply today.</p>
<?php else: ?>
                <p class="note">These figures are for Australian residents for tax. They include the low income tax offset, but not <?php echo $result && $result['levy'] > 0 ? '' : 'the Medicare levy, '; ?>the Medicare levy surcharge, other offsets or study loan repayments.</p>
<?php endif; ?>
<?php if ($result): ?>
                <p class="note">Worked out on <?php echo $today->format('d/m/Y'); ?>.</p>
                <div class="actions js-only">
                    <button type="button" class="secondary" data-copy>Copy result</button>
                    <button type="button" class="secondary" data-print>Print</button>
                </div>
<?php endif; ?>
            </section>

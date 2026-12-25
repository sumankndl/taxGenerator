<?php $first_error = array_key_first($errors); ?>
            <form action="index.php" method="post">
                <!-- On small screens this stays at the top while the form is in view. -->
                <a class="result-bar" href="#result_heading">
<?php if ($result): ?>
                    <span>Tax due <strong><?php echo money($result['tax_due']); ?></strong></span>
                    <span>Left <strong><?php echo money($result['left_after_tax']); ?></strong></span>
<?php else: ?>
                    <span>Your result will show here</span>
<?php endif; ?>
                </a>

                <div class="field<?php echo isset($errors['gross_income']) ? ' invalid' : ''; ?>">
                    <label for="gross_income">Gross income</label>
                    <div class="with-period">
                        <div class="money">
                            <span aria-hidden="true">$</span>
                            <input type="text" inputmode="decimal" autocomplete="off" id="gross_income" name="gross_income" required
                                   value="<?php echo htmlspecialchars($form['gross_income']); ?>"<?php if (isset($errors['gross_income'])): ?> aria-invalid="true" aria-describedby="gross_income_error"<?php endif; ?><?php echo $first_error === 'gross_income' ? ' autofocus' : ''; ?>>
                        </div>
                        <select name="period" aria-label="Income is paid per">
<?php foreach (array_keys(PAY_PERIODS) as $value): ?>
                            <option value="<?php echo $value; ?>"<?php echo $form['period'] === $value ? ' selected' : ''; ?>>per <?php echo $value; ?></option>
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
                               value="<?php echo htmlspecialchars($form['deductions']); ?>"<?php if (isset($errors['deductions'])): ?> aria-invalid="true" aria-describedby="deductions_error"<?php endif; ?><?php echo $first_error === 'deductions' ? ' autofocus' : ''; ?>>
                    </div>
<?php if (isset($errors['deductions'])): ?>
                    <p class="error" id="deductions_error"><?php echo $errors['deductions']; ?></p>
<?php endif; ?>
                </div>

                <fieldset class="field">
                    <legend>Tax rates</legend>
                    <div class="choices">
<?php foreach (RATES as $value => $details): ?>
                        <label><input type="radio" name="rates" value="<?php echo $value; ?>"<?php echo $form['rates'] === $value ? ' checked' : ''; ?>> <?php echo $details['label']; ?></label>
<?php endforeach; ?>
                    </div>
<?php if (isset($errors['rates'])): ?>
                    <p class="error"><?php echo $errors['rates']; ?></p>
<?php endif; ?>
                </fieldset>

                <!-- Hidden by main.css while the historical rates are chosen, because they have no levy. -->
                <div class="field levy">
                    <label class="check"><input type="checkbox" name="levy" value="1" aria-describedby="levy_hint"<?php echo $form['levy'] ? ' checked' : ''; ?>> Add 2% Medicare levy</label>
                    <p class="hint" id="levy_hint">On a low income you may pay less, or nothing.</p>
                </div>

                <div class="form-end">
                    <button type="submit" class="primary">Calculate tax</button>
                    <a class="secondary" href="index.php">Start again</a>
                </div>
                <p id="status" role="status"></p>
                <p id="announcer" class="sr-only" role="status"></p>
            </form>


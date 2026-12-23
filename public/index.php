<?php
// The only PHP file a web server needs to reach. Everything else stays outside this folder.
#Created by: Suman Kandel on 05/10/2021
require __DIR__ . '/../src/input.php';

header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self'; style-src-attr 'unsafe-inline'; "
    . "img-src 'self'; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
// Results show someone's income, so browsers and proxies should not keep a copy.
header('Cache-Control: no-store');

// Without a time zone PHP uses UTC, which shows yesterday's date on Australian mornings.
date_default_timezone_set('Australia/Melbourne');
$today = new DateTimeImmutable();

$form = empty_form();
$errors = [];
$result = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$form, $errors, $amounts] = read_form($_POST);
    if ($errors) {
        http_response_code(422);
    } else {
        $result = calculate_tax($amounts['gross_income'], $amounts['deductions'], $form['rates'], $form['levy']);
    }
}

require __DIR__ . '/../views/page.php';

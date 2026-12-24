<?php
// The whole page. Needs $form, $errors, $result and $today from public/index.php.
function money(int $cents): string
{
    return '$' . number_format(intdiv($cents, 100)) . sprintf('.%02d', $cents % 100);
}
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
            <h1>Tax Payable Calculator</h1>
        </div>
    </header>

    <main class="container">
        <p class="intro">Enter your income to see the tax due, what is left after tax, and how much falls in each bracket.</p>

        <div class="layout">
<?php
require __DIR__ . '/form.php';
require __DIR__ . '/result.php';
?>
        </div>
    </main>

<?php
$footer = [
    'name' => 'Tax Payable Calculator',
    'tagline' => 'Australian income tax by bracket',
    'repository' => 'https://github.com/sumankndl/taxGenerator',
    'licence' => 'MIT License',
];
require __DIR__ . '/footer.php';
?>
</body>
</html>

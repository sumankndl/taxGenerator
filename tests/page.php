<?php
// Tests of the real page, served by PHP's own web server. Loaded by run.php.
$socket = stream_socket_server('tcp://127.0.0.1:0');
$address = stream_socket_get_name($socket, false);
fclose($socket);

$log = tempnam(sys_get_temp_dir(), 'tax');
$server = proc_open(
    [PHP_BINARY, '-d', 'display_errors=1', '-d', 'error_reporting=-1', '-S', $address, '-t', dirname(__DIR__) . '/public'],
    [['pipe', 'r'], ['file', $log, 'w'], ['file', $log, 'w']],
    $pipes
);
register_shutdown_function(function () use ($server, $log) {
    proc_terminate($server);
    proc_close($server);
    @unlink($log);
});

// Returns [status, headers, body]. Posts when $fields is given.
function request(string $path, ?array $fields = null): array
{
    global $address;
    $options = ['ignore_errors' => true, 'timeout' => 10];
    if ($fields !== null) {
        $options += ['method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => http_build_query($fields)];
    }
    $stream = @fopen("http://$address$path", 'r', false, stream_context_create(['http' => $options]));
    if (!$stream) {
        return [0, '', ''];
    }
    $headers = stream_get_meta_data($stream)['wrapper_data'];
    return [(int) explode(' ', $headers[0])[1], implode("\n", $headers), stream_get_contents($stream)];
}

function tax_due(string $body): ?string
{
    return preg_match('/<p class="total">([^<]*)</', $body, $match) ? $match[1] : null;
}

for ($try = 0; $try < 50 && request('/')[0] === 0; $try++) {
    usleep(100000);
}

[$status, $headers, $body] = request('/');
check('page loads', 200, $status);
check('page has no PHP errors', false, (bool) preg_match('/<b>(Warning|Notice|Deprecated|Fatal error)/', $body));
check('current rates are the default', true, str_contains($body, 'value="2026-27" checked'));
check('page starts without a result', null, tax_due($body));
foreach (['Content-Security-Policy', 'X-Content-Type-Options', 'Referrer-Policy', 'Cache-Control: no-store'] as $header) {
    check("header $header", true, str_contains($headers, $header));
}
check('PHP version is not shown', false, str_contains($headers, 'X-Powered-By'));

// [name, fields, tax due]
$posts = [
    ['default rates', ['gross_income' => '85,000'], '$16,020.00'],
    ['historical rates', ['gross_income' => '85000', 'rates' => 'assignment'], '$27,330.00'],
    ['low income', ['gross_income' => '20k'], '$0.00'],
    ['weekly income with levy', ['gross_income' => '1 500', 'period' => 'week', 'levy' => '1'], '$15,480.00'],
    ['income with cents and levy', ['gross_income' => '276288.30', 'levy' => '1'], '$95,725.51'],
    ['deductions', ['gross_income' => '80000', 'deductions' => '5000'], '$13,020.00'],
];
foreach ($posts as [$name, $fields, $tax]) {
    [$status, , $body] = request('/index.php', $fields);
    check("$name status", 200, $status);
    check("$name tax", $tax, tax_due($body));
    check("$name has no PHP errors", false, (bool) preg_match('/<b>(Warning|Notice|Deprecated|Fatal error)/', $body));
}
check('low income with levy shows a warning', true, str_contains(request('/index.php', ['gross_income' => '20000', 'levy' => '1'])[2], 'class="warning"'));

// [name, fields, field with the error]
$mistakes = [
    ['no income', [], 'gross_income_error'],
    ['text income', ['gross_income' => 'abc'], 'gross_income_error'],
    ['list instead of text', ['gross_income' => ['1']], 'gross_income_error'],
    ['bad deductions', ['gross_income' => '1', 'deductions' => '-5'], 'deductions_error'],
    ['list of deductions', ['gross_income' => '1', 'deductions' => ['1']], 'deductions_error'],
    ['unknown period', ['gross_income' => '1', 'period' => 'day'], 'gross_income_error'],
    ['unknown rates', ['gross_income' => '1', 'rates' => 'none'], 'Choose one of the listed tax rates.'],
];
foreach ($mistakes as [$name, $fields, $expected]) {
    [$status, , $body] = request('/index.php', $fields);
    check("$name status", 422, $status);
    check("$name message", true, str_contains($body, $expected));
    check("$name has no result", null, tax_due($body));
}

$body = request('/index.php', ['gross_income' => '"><script>alert(1)</script>'])[2];
check('typed HTML is escaped', false, str_contains($body, '<script>alert'));

// Files outside public/ must not be served. PHP's server answers unknown addresses with the page itself.
foreach (['/src/rates.php', '/README.md', '/tests/run.php', '/.git/config', '/views/footer.php', '/docs/Tax_table.docx'] as $path) {
    [$status, , $body] = request($path);
    check("$path stays private", true, $status === 404 || str_contains($body, '<h1>Tax Payable Calculator</h1>'));
}
foreach (['/main.css', '/app.js', '/assets/sumanos-logo.webp'] as $path) {
    check("$path loads", 200, request($path)[0]);
}

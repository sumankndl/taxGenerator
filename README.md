# taxGenerator

Australian tax payable calculator in PHP, first built in 2021 with if-else statements for a class assignment.

## Run it

Needs PHP 8.0 or later.

```
php -S localhost:8000 -t public
```

Open http://localhost:8000.

On a web host, set the site's document root to the `public` folder. The other folders must not be reachable from the web.

## Features

- Income per year, month, fortnight or week. Weeks count as 52 a year and fortnights as 26.
- Tax due, what is left after tax for each pay period, and how much falls in each bracket.
- Low income tax offset, applied automatically with the 2026-27 rates.
- Optional 2% Medicare levy with the 2026-27 rates. The low income reduction is not worked out, because the 2026-27 limits had not been announced in December 2026. The page warns people it may affect.
- Accepts amounts such as `75000`, `75,000`, `75 000` and `75k`.
- Results update as you type, and can be copied or printed. The form also works without JavaScript.

## Tax rates

- **2026-27 resident rates:** the default, for 1 July 2026 to 30 June 2027. The page shows a warning after that date.
- **Historical assignment rates:** the rates in `docs/Tax_table.docx`. They do not apply today.

To update a rate, change `src/rates.php`. The 15% rate is due to fall to 14% on 1 July 2027.

This is a learning project, not tax advice.

## Files

- `public/`: the page, styles, script and images. The only folder a web server should serve.
- `src/`: rates, calculation and form checks.
- `views/`: the HTML.
- `tests/`: tests of the calculation and the page. `original_rates.php` keeps the 2021-style if-else code as a cross-check.
- `docs/`: the original assignment table.

## Design

The logo, colours, fonts and footer layout come from [sumankandel.com](https://sumankandel.com). Geist and JetBrains Mono are used under the SIL Open Font License, included in `public/assets/`.

## Test it

```
php tests/run.php
```

GitHub runs the same tests on every push.

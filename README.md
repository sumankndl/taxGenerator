# taxGenerator

Australian tax payable calculator in PHP, built with if-else statements from the resident tax rates in `Tax_table.docx`.

## Run it

Needs PHP 8.0 or later.

```
php -S localhost:8000
```

Open http://localhost:8000.

## Features

- Income per year, month, fortnight or week. Weeks count as 52 a year and fortnights as 26.
- Tax due, what is left after tax for each pay period, and how much falls in each bracket.
- Optional 2% Medicare levy with the 2026-27 rates. The reduction for low incomes is not worked out.
- Results update as you type, and can be copied or printed. The form also works without JavaScript.

## Tax rates

- **Assignment table:** the rates in `Tax_table.docx`. These are old rates and do not apply today.
- **2026-27 resident rates:** for 1 July 2026 to 30 June 2027. Tax offsets are not included.

This is a learning project, not tax advice.

## Design

The logo, colours, fonts and footer layout come from [sumankandel.com](https://sumankandel.com). Geist and JetBrains Mono are used under the SIL Open Font License, included in `assets/`.

## Test it

```
php tests/run.php
```

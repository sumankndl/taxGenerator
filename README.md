# taxGenerator

Australian tax payable calculator in PHP, built with if-else statements from the resident tax rates in `Tax_table.docx`.

## Run it

Needs PHP 8.0 or later.

```
php -S localhost:8000
```

Open http://localhost:8000, enter gross income and any deductions, and choose a set of rates.

## Tax rates

- **Assignment table:** the rates in `Tax_table.docx`. These are old rates and do not apply today.
- **2026-27 resident rates:** for 1 July 2026 to 30 June 2027. The Medicare levy and tax offsets are not included.

This is a learning project, not tax advice.

## Design

The logo, colours and Geist font come from [sumankandel.com](https://sumankandel.com). Geist is used under the SIL Open Font License, in `assets/Geist-OFL.txt`.

## Test it

```
php tests/run.php
```

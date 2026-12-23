<?php
// Every rate and limit used by the calculator. To change a rate, change it here only.
//
//   label     shown on the page
//   ends      last day the rates apply, or null for rates kept only as history
//   brackets  [from, to, rate as a percentage]; the last bracket has no upper limit
//   offset    low income tax offset, or null:
//             max is the full amount; each taper is [from, amount at that income, cents lost per dollar]
//   levy      Medicare levy, or null:
//             rate is a percentage; the limits are the singles limits for levy_year
const RATES = [
    '2026-27' => [
        'label' => '2026-27 resident rates',
        'ends' => '2027-06-30',
        'brackets' => [[0, 18200, 0], [18200, 45000, 15], [45000, 135000, 30], [135000, 190000, 37], [190000, null, 45]],
        'offset' => ['max' => 700, 'tapers' => [[37500, 700, 5], [45000, 325, 1.5]]],
        // The 2026-27 low income limits had not been announced in December 2026,
        // so the page charges the full levy and warns people below the last known limit.
        'levy' => ['rate' => 2, 'levy_year' => '2025-26', 'none_up_to' => 28011, 'reduced_up_to' => 35013],
    ],
    // From docs/Tax_table.docx (Table 1. Resident tax rates).
    'assignment' => [
        'label' => 'Historical assignment rates',
        'ends' => null,
        'brackets' => [[0, 6000, 0], [6000, 20000, 17], [20000, 50000, 30], [50000, 60000, 42], [60000, null, 47]],
        'offset' => null,
        'levy' => null,
    ],
];

const DEFAULT_RATES = '2026-27';

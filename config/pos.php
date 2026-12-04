<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Point of Sale Currency Configuration
    |--------------------------------------------------------------------------
    |
    | Default currency representation for menu pricing, POS cart transactions,
    | kitchen tickets, and cash drawer reconciliations.
    |
    */
    'currency' => [
        'code' => env('POS_CURRENCY_CODE', 'PHP'),
        'symbol' => env('POS_CURRENCY_SYMBOL', '₱'),
        'precision' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Kitchen Display System (KDS) Configuration
    |--------------------------------------------------------------------------
    |
    | Grace window (in minutes) during which a served ticket can still be
    | recalled back to the ready queue if bumped by mistake. Set to 0 to
    | disallow recalls once a ticket is marked served.
    |
    */
    'kitchen' => [
        'recall_window_minutes' => (int) env('KITCHEN_RECALL_WINDOW_MINUTES', 5),
    ],
];

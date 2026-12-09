<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Company identity
    |--------------------------------------------------------------------------
    |
    | Shown in the sidebar, on order slips and invoices.
    |
    */

    'company' => [
        'name' => env('BEREX_COMPANY_NAME', 'Berex Médical'),
        'tagline' => env('BEREX_COMPANY_TAGLINE', 'Consommables médicaux'),
        'address' => env('BEREX_COMPANY_ADDRESS', ''),
        'phone' => env('BEREX_COMPANY_PHONE', ''),
        'email' => env('BEREX_COMPANY_EMAIL', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Money
    |--------------------------------------------------------------------------
    */

    'currency' => env('BEREX_CURRENCY', 'FCFA'),

    'currency_decimals' => (int) env('BEREX_CURRENCY_DECIMALS', 0),

    /*
    |--------------------------------------------------------------------------
    | Stock alerts
    |--------------------------------------------------------------------------
    |
    | Alert threshold proposed for new products (it can be changed per product).
    | Staff receive an e-mail when a product falls to this level and when it runs out.
    |
    */

    'default_alert_threshold' => (int) env('BEREX_DEFAULT_ALERT_THRESHOLD', 500),

];

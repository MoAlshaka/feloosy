<?php

return [
    'name' => env('FELOOSY_NAME', 'فُلوسي'),
    'brand' => env('FELOOSY_BRAND', 'Feloosy'),

    'base_currency' => env('FELOOSY_BASE_CURRENCY', 'EGP'),

    /*
     | Open or closed sign-up. Locally it stays open so a fresh install can be
     | used at once; on a public URL a money app should not let strangers make
     | an account, so set REGISTRATION_OPEN=false in production.
     */
    'registration_open' => (bool) env('REGISTRATION_OPEN', true),

    /*
     | Token the scheduled-work endpoint expects. Empty disables the endpoint
     | (it answers 404), which is the safe default.
     */
    'cron_token' => env('CRON_TOKEN'),

    /*
     | Push delivery: "log" writes every message to the push_log table, which is
     | what you want on a local XAMPP machine. Set FCM_SERVER_KEY and switch the
     | driver to "fcm" to send real Android notifications.
     */
    'push_driver' => env('FELOOSY_PUSH_DRIVER', 'log'),
    'fcm_server_key' => env('FCM_SERVER_KEY'),
    'fcm_endpoint' => env('FCM_ENDPOINT', 'https://fcm.googleapis.com/fcm/send'),

    'currency_symbols' => [
        'EGP' => 'ج.م',
        'USD' => '$',
        'EUR' => '€',
        'SAR' => 'ر.س',
        'AED' => 'د.إ',
        'GBP' => '£',
        'KWD' => 'د.ك',
        'QAR' => 'ر.ق',
        'TRY' => '₺',
    ],
];

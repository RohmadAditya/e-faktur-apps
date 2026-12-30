<?php

return [
    'admin' => [
        'name' => env('ADMIN_NAME', 'Rohmad Aditya'),
        'email' => env('ADMIN_EMAIL', 'rohmadaditya20@gmail.com'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    'defaults' => [
        'seller_name' => env('DEFAULT_SELLER_NAME', ''),
        'seller_npwp' => env('DEFAULT_SELLER_NPWP', ''),
        'seller_address' => env('DEFAULT_SELLER_ADDRESS', ''),
        'payment_terms' => env('DEFAULT_PAYMENT_TERMS', 'BCA 555-509-3058 a/n ROHMAD ADITYA'),
        'currency' => 'IDR',
        'tax_rate' => 11.00,
    ],

    'currencies' => [
        'IDR' => 'Rupiah (IDR)',
        'USD' => 'Dollar Amerika (USD)',
    ],
];

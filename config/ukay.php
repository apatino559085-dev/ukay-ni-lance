<?php

return [
    'currency' => env('UKAY_CURRENCY', 'PHP'),
    'currency_symbol' => '₱',

    'inventory' => [
        // Enforce stock_quantity <= 1 when product is_unique = true
        'enforce_unique_max_qty' => (bool) env('UKAY_ENFORCE_UNIQUE_MAX_QTY', true),
        // Minutes before an unpaid/abandoned checkout reservation expires
        'reservation_minutes' => (int) env('UKAY_RESERVATION_MINUTES', 30),
        // Low-stock threshold shown on Admin Dashboard
        'low_stock_threshold' => (int) env('UKAY_LOW_STOCK_THRESHOLD', 2),
    ],

    'shipping' => [
        'free_shipping_threshold' => (float) env('UKAY_FREE_SHIPPING_THRESHOLD', 3500),
        'zones' => [
            'NCR' => (float) env('UKAY_SHIPPING_NCR', 95),
            'Luzon' => (float) env('UKAY_SHIPPING_LUZON', 120),
            'Visayas' => (float) env('UKAY_SHIPPING_VISAYAS', 160),
            'Mindanao' => (float) env('UKAY_SHIPPING_MINDANAO', 180),
        ],
        'default_rate' => (float) env('UKAY_SHIPPING_LUZON', 120),
    ],

    'payments' => [
        'default_gateway' => env('PAYMENT_GATEWAY', 'maya'),
        'maya' => [
            'env' => env('MAYA_ENV', 'sandbox'),
            'sandbox_base_url' => env('MAYA_SANDBOX_URL', 'https://pg-sandbox.paymaya.com'),
            'production_base_url' => env('MAYA_PRODUCTION_URL', 'https://pg.paymaya.com'),
            'public_key' => env('MAYA_PUBLIC_KEY'),
            'secret_key' => env('MAYA_SECRET_KEY'),
            'verify_webhook_ip' => (bool) env('MAYA_VERIFY_WEBHOOK_IP', false),
            'webhook_allowed_ips' => array_filter(array_map('trim', explode(',', (string) env('MAYA_WEBHOOK_ALLOWED_IPS', '13.229.160.234,3.1.199.75')))),
        ],
    ],
];

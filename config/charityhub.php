<?php

return [
    'app_name' => env('APP_NAME', 'CharityHub'),
    'admin_email' => 'admin@charityhub.local',

    'payment' => [
        'min_donation' => 0.01,
        'supported_methods' => ['credit_card', 'debit_card', 'paypal', 'bank_transfer'],
        'timeout' => 30,
    ],

    'donations' => [
        'require_verification' => false,
        'auto_refund_after_days' => 90,
        'transaction_prefix' => 'TXN',
    ],

    'subscriptions' => [
        'allowed_frequencies' => ['weekly', 'monthly', 'yearly'],
        'min_amount' => 1,
        'max_amount' => 10000,
    ],

    'campaigns' => [
        'min_goal' => 100,
        'max_goal' => 1000000,
        'draft_expiry_days' => 30,
    ],

    'roles' => [
        'admin' => 'admin',
        'donor' => 'donor',
        'volunteer' => 'volunteer',
    ],
];

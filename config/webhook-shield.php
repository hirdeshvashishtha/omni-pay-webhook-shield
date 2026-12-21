<?php

use HirdeshVashishtha\WebhookShield\Verifiers\CashfreeVerifier;
use HirdeshVashishtha\WebhookShield\Verifiers\CustomHmacVerifier;
use HirdeshVashishtha\WebhookShield\Verifiers\RazorpayVerifier;
use HirdeshVashishtha\WebhookShield\Verifiers\StripeVerifier;

return [
    'cache_store' => env('WEBHOOK_SHIELD_CACHE_STORE', 'redis'),
    'key_prefix' => env('WEBHOOK_SHIELD_KEY_PREFIX', 'webhook-shield'),
    'idempotency_ttl' => (int) env('WEBHOOK_SHIELD_TTL', 86400),
    'lock_ttl' => (int) env('WEBHOOK_SHIELD_LOCK_TTL', 60),
    'timestamp_tolerance' => (int) env('WEBHOOK_SHIELD_TOLERANCE', 300),
    'secrets' => [
        'razorpay' => env('RAZORPAY_WEBHOOK_SECRET'),
        'cashfree' => env('CASHFREE_WEBHOOK_SECRET'),
        'stripe' => env('STRIPE_WEBHOOK_SECRET'),
        'custom' => env('CUSTOM_WEBHOOK_SECRET'),
    ],
    'verifiers' => [
        'razorpay' => RazorpayVerifier::class,
        'cashfree' => CashfreeVerifier::class,
        'stripe' => StripeVerifier::class,
        'custom' => CustomHmacVerifier::class,
    ],
];

<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Payment Provider Driver
    |--------------------------------------------------------------------------
    |
    | Supported drivers: "mock" (default for local development and demos).
    | Structured behind PaymentProviderInterface so a real provider such as
    | Paystack can be plugged in via configuration without changing controllers.
    |
    */
    'driver' => env('PAYMENT_PROVIDER', 'mock'),

    'currency' => env('PAYMENT_CURRENCY', 'NGN'),

    /*
    |--------------------------------------------------------------------------
    | Webhook Signature Secret
    |--------------------------------------------------------------------------
    |
    | Shared secret used to verify incoming payment webhook HMAC-SHA512
    | signatures using timing-safe hash_equals comparison.
    |
    */
    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | Demo Simulation Toggle
    |--------------------------------------------------------------------------
    |
    | Controls whether the UI demo webhook simulator endpoint is active.
    | Should always be false when running against a live payment provider.
    |
    */
    'demo_simulation_enabled' => env('PAYMENT_DEMO_SIMULATION', true),

];

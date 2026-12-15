<?php

return [
    'headers' => [
        'frame_options' => env('SECURITY_FRAME_OPTIONS', 'SAMEORIGIN'),
        'referrer_policy' => env('SECURITY_REFERRER_POLICY', 'strict-origin-when-cross-origin'),
        'permissions_policy' => env('SECURITY_PERMISSIONS_POLICY', 'camera=(), microphone=(), geolocation=(), payment=()'),
        'hsts_max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
        'csp_enabled' => (bool) env('SECURITY_CSP_ENABLED', true),
    ],

    'retention' => [
        'outbox_sent_days' => max(7, (int) env('RETENTION_OUTBOX_SENT_DAYS', 30)),
        'outbox_failed_days' => max(14, (int) env('RETENTION_OUTBOX_FAILED_DAYS', 90)),
        'inquiry_anonymize_days' => max(90, (int) env('RETENTION_INQUIRY_ANONYMIZE_DAYS', 365)),
    ],
];

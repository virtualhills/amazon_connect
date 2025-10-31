<?php

declare(strict_types=1);

return [
    'allowed_return_url_regex' => env('BROKER_ALLOWED_RETURN_URL_REGEX'),
    'hmac_header' => env('BROKER_HMAC_HEADER', 'X-Broker-Signature'),
    'timestamp_header' => env('BROKER_TIMESTAMP_HEADER', 'X-Broker-Timestamp'),
    'nonce_header' => env('BROKER_NONCE_HEADER', 'X-Broker-Nonce'),
    'state_ttl_seconds' => (int) env('BROKER_STATE_TTL_SECONDS', 600),
    'nonce_ttl_seconds' => (int) env('BROKER_NONCE_TTL_SECONDS', 600),
    'webhook_max_attempts' => (int) env('BROKER_WEBHOOK_MAX_ATTEMPTS', 5),
    'webhook_backoff' => array_map(
        static fn (string $value): int => (int) $value,
        explode(',', env('BROKER_WEBHOOK_BACKOFF', '60,300,900,1800,3600'))
    ),
    'state_cache_store' => env('BROKER_STATE_CACHE_STORE', 'redis'),
];

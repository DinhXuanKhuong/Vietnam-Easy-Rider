<?php

return [
    'allow_indexing' => filter_var(
        env('SEO_ALLOW_INDEXING', env('APP_ENV') === 'production'),
        FILTER_VALIDATE_BOOLEAN,
    ),
    'enforce_canonical_host' => filter_var(
        env('SEO_ENFORCE_CANONICAL_HOST', false),
        FILTER_VALIDATE_BOOLEAN,
    ),
    'staging_basic_auth_user' => env('STAGING_AUTH_USER'),
    'staging_basic_auth_password' => env('STAGING_AUTH_PASSWORD'),
    'sitemap_cache_ttl' => max(5, min(60, (int) env('SEO_SITEMAP_CACHE_TTL', 30))),
];

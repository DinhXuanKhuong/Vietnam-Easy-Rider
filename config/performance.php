<?php

return [
    'public_cache_ttl' => max(0, min(60, (int) env('PUBLIC_CACHE_TTL', 45))),
];

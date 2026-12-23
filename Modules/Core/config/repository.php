<?php

return [
    'cache' => [
        // Master switch. A repository must ALSO set $cacheable = true.
        'enabled' => env('REPOSITORY_CACHE', true),
        // null = default cache store. Use redis or memcached in production.
        'store' => env('REPOSITORY_CACHE_STORE'),
        // Seconds. This also bounds staleness from writes made outside Laravel.
        'ttl' => (int) env('REPOSITORY_CACHE_TTL', 600),
        // Writes to these tables never invalidate anything.
        'ignored_tables' => ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'migrations'],
    ],
    'per_page' => 15,
    'max_per_page' => 100,
];

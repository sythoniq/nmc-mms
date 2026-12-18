<?php

/**
 * Configuration for the hand-rolled JWT authentication layer.
 *
 * Reads `JWT_SECRET` from environment variables and falls back to `APP_KEY`
 * only if `JWT_SECRET` is unset (e.g., in fresh test environments).
 */
return [
    'secret' => env('JWT_SECRET', env('APP_KEY')),
    'ttl' => (int) env('JWT_TTL', 1800),
];

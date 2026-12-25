<?php

use Bayfront\Bones\Application\Utilities\App;

/*
 * Configuration required by Bones.
 *
 * For more information, see:
 * https://github.com/bayfrontmedia/bones/blob/master/docs/usage/config.md
 */

return [
    'namespace' => 'App\\', // Namespace for the app/ directory, as specified in composer.json
    'key' => App::getEnv('APP_KEY'), // Unique to the app, not to the environment
    'debug' => App::getEnv('APP_DEBUG'),
    'environment' => App::getEnv('APP_ENVIRONMENT'), // e.g.: "dev", "staging", "qa", "prod"
    'timezone' => App::getEnv('APP_TIMEZONE'), // See: https://www.php.net/manual/en/timezones.php
    // Optional config values
    'request' => [
        'trusted_proxies' => [], // Exact IP addresses or CIDR ranges (IPv4 or IPv6). Use an empty array if not behind a proxy
        'ip_headers' => ['X-Forwarded-For'] // Headers used to detect the client IP address, in order of priority
    ],
    'migrations_table' => 'migrations', // Name of the database migrations table
    'hide_exception_messages' => true, // Hide messages of 5xx exceptions when not in debug mode
    'throw_deprecations' => true, // Convert PHP deprecation notices into exceptions
    // Begin app-specific config
    'buckets_table' => 'buckets', // Buckets table name
    'logs_table' => 'logs', // Logs table name
    'slow_response_duration' => 1 // Elapsed duration (in seconds) to begin logging slow responses
];
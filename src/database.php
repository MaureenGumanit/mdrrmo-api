<?php
declare(strict_types=1);

/**
 * Database configuration for Render PostgreSQL.
 * Render supplies DATABASE_URL. Explicit DB_* variables are also supported.
 */

$databaseUrl = getenv('DATABASE_URL') ?: '';

if ($databaseUrl !== '') {
    $parts = parse_url($databaseUrl);

    if ($parts === false || empty($parts['host']) || empty($parts['path'])) {
        throw new RuntimeException('DATABASE_URL is not a valid PostgreSQL connection URL.');
    }

    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if (!in_array($scheme, ['postgres', 'postgresql'], true)) {
        throw new RuntimeException('DATABASE_URL must use the postgres or postgresql scheme.');
    }

    $database = ltrim($parts['path'], '/');
    if ($database === '') {
        throw new RuntimeException('DATABASE_URL does not contain a database name.');
    }

    return [
        'host' => $parts['host'],
        'port' => (string)($parts['port'] ?? 5432),
        'database' => rawurldecode($database),
        'username' => rawurldecode((string)($parts['user'] ?? '')),
        'password' => rawurldecode((string)($parts['pass'] ?? '')),
        'sslmode' => 'require',
    ];
}

$config = [
    'host' => getenv('DB_HOST') ?: '',
    'port' => getenv('DB_PORT') ?: '5432',
    'database' => getenv('DB_NAME') ?: '',
    'username' => getenv('DB_USER') ?: '',
    'password' => getenv('DB_PASSWORD') ?: '',
    'sslmode' => getenv('DB_SSLMODE') ?: 'require',
];

foreach (['host', 'database', 'username', 'password'] as $field) {
    if ($config[$field] === '') {
        throw new RuntimeException('Database configuration is missing. Set DATABASE_URL on Render.');
    }
}

return $config;

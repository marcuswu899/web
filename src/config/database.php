<?php

declare(strict_types=1);

/**
 * Database connection configuration for OceanBite Virtual Kitchen.
 * Update the fallback values below if deploying to a different MySQL host or account.
 */
function getDbConfig(): array
{
    return [
        'host' => getenv('OCEANBITE_DB_HOST') ?: 'mysql',
        'port' => getenv('OCEANBITE_DB_PORT') ?: '3306',
        'dbname' => getenv('OCEANBITE_DB_NAME') ?: 'oceanbite',
        'username' => getenv('OCEANBITE_DB_USER') ?: 'oceanbite_user',
        'password' => getenv('OCEANBITE_DB_PASS') ?: 'oceanbite_pass',
        'charset' => 'utf8mb4',
    ];
}

/**
 * Create a shared PDO MySQL connection with strict error and fetch defaults.
 */
function getDbConnection(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = getDbConfig();
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['dbname'],
        $cfg['charset']
    );

    $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

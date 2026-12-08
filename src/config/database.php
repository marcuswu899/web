<?php

declare(strict_types=1);

/**
 * Lightweight zero-dependency parser for KEY=VALUE lines in a .env file.
 */
function loadEnvFile(string $envPath): array
{
    static $cache = [];
    if (isset($cache[$envPath])) {
        return $cache[$envPath];
    }

    if (!is_readable($envPath)) {
        return $cache[$envPath] = [];
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $cache[$envPath] = [];
    }

    $vars = [];
    foreach ($lines as $rawLine) {
        $line = trim($rawLine);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        $eqPos = strpos($line, '=');
        if ($eqPos === false) {
            continue;
        }

        $key = trim(substr($line, 0, $eqPos));
        $value = trim(substr($line, $eqPos + 1));

        // Strip matching surrounding quotes ("..." or '...')
        if (strlen($value) >= 2) {
            $first = $value[0];
            $last = $value[strlen($value) - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $value = substr($value, 1, -1);
            }
        }

        if ($key !== '') {
            $vars[$key] = $value;
        }
    }

    return $cache[$envPath] = $vars;
}

/**
 * Read a configuration value with priority: OS/Docker env > src/.env > fallback.
 */
function getEnvValue(string $key, string $default): string
{
    $sysVal = getenv($key);
    if ($sysVal !== false && $sysVal !== '') {
        return (string) $sysVal;
    }

    $fileVars = loadEnvFile(__DIR__ . '/../.env');
    if (isset($fileVars[$key]) && $fileVars[$key] !== '') {
        return $fileVars[$key];
    }

    return $default;
}

/**
 * Database connection configuration for OceanBite Virtual Kitchen.
 * Edit src/.env (or set OCEANBITE_DB_* environment variables) to override.
 */
function getDbConfig(): array
{
    return [
        'host' => getEnvValue('OCEANBITE_DB_HOST', 'mysql'),
        'port' => getEnvValue('OCEANBITE_DB_PORT', '3306'),
        'dbname' => getEnvValue('OCEANBITE_DB_NAME', 'oceanbite'),
        'username' => getEnvValue('OCEANBITE_DB_USER', 'oceanbite_user'),
        'password' => getEnvValue('OCEANBITE_DB_PASS', 'oceanbite_pass'),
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

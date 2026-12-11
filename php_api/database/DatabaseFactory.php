<?php

require_once __DIR__ . '/PdoDatabase.php';

final class DatabaseFactory
{
    public static function connect(): DatabaseConnection
    {
        $fileConfig = self::readFileConfig();
        $driver = strtolower(self::configValue('DB_DRIVER', 'sqlite', $fileConfig));
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        if ($driver === 'sqlite') {
            $configuredPath = self::configValue('DB_SQLITE_PATH', 'bookkeeping.sqlite', $fileConfig);
            $path = self::isAbsolutePath($configuredPath)
                ? $configuredPath
                : dirname(__DIR__) . DIRECTORY_SEPARATOR . $configuredPath;

            $pdo = new PDO('sqlite:' . $path, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA journal_mode = WAL');
            $pdo->exec('PRAGMA busy_timeout = 5000');

            return new PdoDatabase($pdo, 'sqlite');
        }

        if ($driver !== 'pgsql') {
            throw new RuntimeException('Unsupported DB_DRIVER. Use "sqlite" or "pgsql".');
        }

        if (!extension_loaded('pdo_pgsql')) {
            throw new RuntimeException('The pdo_pgsql PHP extension is required for DB_DRIVER=pgsql.');
        }

        $host = self::requiredConfigValue('DB_PGSQL_HOST', $fileConfig);
        $port = self::configValue('DB_PGSQL_PORT', '5432', $fileConfig);
        $database = self::configValue('DB_PGSQL_DATABASE', 'postgres', $fileConfig);
        $username = self::requiredConfigValue('DB_PGSQL_USERNAME', $fileConfig);
        $password = self::requiredConfigValue('DB_PGSQL_PASSWORD', $fileConfig);
        $sslmode = self::configValue('DB_PGSQL_SSLMODE', 'require', $fileConfig);
        $schema = 'mybookkeeping';

        $dsn = sprintf(
            'pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',
            $host,
            $port,
            $database,
            $sslmode
        );
        $pdo = new PDO(
            $dsn,
            $username,
            $password,
            $options + [PDO::ATTR_EMULATE_PREPARES => false]
        );
        $pdo->exec('SET search_path TO "' . $schema . '"');

        return new PdoDatabase($pdo, 'pgsql');
    }

    private static function readFileConfig(): array
    {
        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
        if (!is_file($path)) {
            return [];
        }

        $config = parse_ini_file($path, false, INI_SCANNER_RAW);
        if ($config === false) {
            throw new RuntimeException('Unable to parse the php_api .env file.');
        }

        return $config;
    }

    private static function configValue(string $key, string $default, array $fileConfig): string
    {
        $environmentValue = getenv($key);
        if ($environmentValue !== false) {
            return (string)$environmentValue;
        }

        if (array_key_exists($key, $fileConfig)) {
            return (string)$fileConfig[$key];
        }

        return $default;
    }

    private static function requiredConfigValue(string $key, array $fileConfig): string
    {
        $value = self::configValue($key, '', $fileConfig);
        if ($value === '') {
            throw new RuntimeException('Missing required database configuration: ' . $key);
        }

        return $value;
    }

    private static function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, DIRECTORY_SEPARATOR)
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;
    }
}

<?php
namespace App;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        $databaseUrl = getenv('DATABASE_URL');
        if ($databaseUrl) {
            $parts = parse_url($databaseUrl);
            if (!$parts || empty($parts['host']) || empty($parts['path'])) {
                throw new RuntimeException('DATABASE_URL is not a valid PostgreSQL connection URL.');
            }
            $host = $parts['host'];
            $port = $parts['port'] ?? 5432;
            $database = ltrim($parts['path'], '/');
            $user = isset($parts['user']) ? rawurldecode($parts['user']) : '';
            $password = isset($parts['pass']) ? rawurldecode($parts['pass']) : '';
            $query = [];
            if (!empty($parts['query'])) parse_str($parts['query'], $query);
            $sslMode = $query['sslmode'] ?? (getenv('DB_SSLMODE') ?: 'require');
            $dsn = sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=%s', $host, $port, $database, $sslMode);
        } else {
            $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '5432', getenv('DB_NAME') ?: 'clouddd_tcg');
            $user = getenv('DB_USERNAME') ?: 'postgres';
            $password = getenv('DB_PASSWORD') ?: '';
        }

        self::$pdo = new PDO($dsn, $user, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 10,
        ]);
        return self::$pdo;
    }
}

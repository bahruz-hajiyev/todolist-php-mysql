<?php
declare(strict_types=1);

/**
 * Singleton PDO database connection manager with strict prepared statements.
 */
class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $configPath = __DIR__ . '/../config/db.php';
            if (!file_exists($configPath)) {
                throw new RuntimeException('Database configuration file is missing.');
            }

            $cfg = require $configPath;
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                $cfg['host'],
                $cfg['dbname'],
                $cfg['charset'] ?? 'utf8mb4'
            );

            try {
                self::$instance = new PDO($dsn, $cfg['user'], $cfg['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                error_log('Database connection failed: ' . $e->getMessage());
                http_response_code(500);
                exit('Database connection error. Please check server configuration.');
            }
        }

        return self::$instance;
    }
}

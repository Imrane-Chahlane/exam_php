<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

final class Database
{
    private static ?PDO $instance = null;

    private function __construct()
    {
    }

    public static function getInstance(): PDO
    {
        if (!self::$instance instanceof PDO) {
            self::$instance = getPDO();
        }

        return self::$instance;
    }
}

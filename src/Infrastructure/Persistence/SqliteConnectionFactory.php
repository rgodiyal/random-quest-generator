<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Infrastructure\Persistence;

use PDO;

final class SqliteConnectionFactory
{
    public static function create(string $databasePath): PDO
    {
        $pdo = new PDO('sqlite:' . $databasePath);

        $pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $pdo->setAttribute(
            PDO::ATTR_DEFAULT_FETCH_MODE,
            PDO::FETCH_ASSOC
        );

        $pdo->exec('PRAGMA foreign_keys = ON');

        return $pdo;
    }
}
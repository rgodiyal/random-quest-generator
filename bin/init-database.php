<?php

declare(strict_types=1);

use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteConnectionFactory;

require dirname(__DIR__) . '/vendor/autoload.php';

$databaseDirectory = dirname(__DIR__) . '/database';
$databasePath = $databaseDirectory . '/quest-generator.sqlite';

$pdo = SqliteConnectionFactory::create($databasePath);

$schema = file_get_contents($databaseDirectory . '/schema.sql');

if ($schema === false) {
    throw new RuntimeException('Unable to read database schema.');
}

$pdo->exec($schema);

echo "Database initialized successfully.\n";
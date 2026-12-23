<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Infrastructure\Persistence;

use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRequirements;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Domain\Quest\Reward;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteQuestHistory;

final class SqliteQuestHistoryTest extends TestCase
{
    private PDO $pdo;
    private SqliteQuestHistory $history;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');

        $this->pdo->setAttribute(
            PDO::ATTR_ERRMODE,
            PDO::ERRMODE_EXCEPTION
        );

        $this->pdo->exec(
            'CREATE TABLE quest_history (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                player_id TEXT NOT NULL,
                quest_signature TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (player_id, quest_signature)
            )'
        );

        $this->history = new SqliteQuestHistory($this->pdo);
    }

    private function createSignature(): QuestSignature
    {
        $quest = new Quest(
            action: 'collect',
            target: 'apples',
            quantity: 10,
            location: 'old_orchard',
            destination: 'village_merchant',
            reward: new Reward('coins', 50),
            requirements: new QuestRequirements([])
        );

        return new QuestSignature($quest);
    }

    public function test_it_returns_false_when_quest_has_not_been_received(): void
    {
        $signature = $this->createSignature();

        self::assertFalse(
            $this->history->hasReceived('player-1', $signature)
        );
    }

    public function test_it_records_a_quest_in_player_history(): void
    {
        $signature = $this->createSignature();

        $this->history->record('player-1', $signature);

        self::assertTrue(
            $this->history->hasReceived('player-1', $signature)
        );
    }

    public function test_different_players_can_receive_the_same_quest(): void
    {
        $signature = $this->createSignature();

        $this->history->record('player-1', $signature);

        self::assertTrue(
            $this->history->hasReceived('player-1', $signature)
        );

        self::assertFalse(
            $this->history->hasReceived('player-2', $signature)
        );
    }

    public function test_it_prevents_duplicate_records_for_same_player(): void
    {
        $signature = $this->createSignature();

        $this->history->record('player-1', $signature);

        $this->expectException(PDOException::class);

        $this->history->record('player-1', $signature);
    }

    public function test_quest_history_persists_after_reconnecting_to_database(): void
    {
        $databasePath = tempnam(sys_get_temp_dir(), 'rqg_test_');

        try {
            $firstConnection = new PDO('sqlite:' . $databasePath);
            $firstConnection->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $firstConnection->exec(
                'CREATE TABLE quest_history (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    player_id TEXT NOT NULL,
                    quest_signature TEXT NOT NULL,
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE (player_id, quest_signature)
                )'
            );

            $firstHistory = new SqliteQuestHistory($firstConnection);
            $signature = $this->createSignature();

            $firstHistory->record('player-1', $signature);

            $firstConnection = null;

            $secondConnection = new PDO('sqlite:' . $databasePath);
            $secondConnection->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $secondHistory = new SqliteQuestHistory($secondConnection);

            self::assertTrue(
                $secondHistory->hasReceived('player-1', $signature)
            );
        } finally {
            if (file_exists($databasePath)) {
                unlink($databasePath);
            }
        }
    }

}

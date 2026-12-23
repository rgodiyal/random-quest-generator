<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Infrastructure\Persistence;

use PDO;
use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestComponentCatalog;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRequirements;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestStatus;
use Rahul\RandomQuestGenerator\Domain\Quest\Reward;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteQuestHistory;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteQuestRepository;

final class SqliteQuestRepositoryTest extends TestCase
{
    private QuestComponentCatalog $catalog;

    protected function setUp(): void
    {
        $filePath = dirname(__DIR__, 4) . '/data/quest-components.json';

        $data = json_decode(
            file_get_contents($filePath),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->catalog = new QuestComponentCatalog($data);
    }

    public function testItSavesQuestForPlayer(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec(
            'CREATE TABLE player_quests (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                player_id TEXT NOT NULL,
                quest_signature TEXT NOT NULL,
                action TEXT NOT NULL,
                target TEXT NOT NULL,
                quantity INTEGER NOT NULL,
                location TEXT NOT NULL,
                destination TEXT NOT NULL,
                reward_type TEXT NOT NULL,
                reward_amount INTEGER NOT NULL,
                status TEXT NOT NULL,
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE (player_id, quest_signature)
            )'
        );

        $repository = new SqliteQuestRepository($pdo, $this->catalog);

        $quest = new Quest(
            action: 'collect',
            target: 'apples',
            quantity: 10,
            location: 'old_orchard',
            destination: 'village_merchant',
            reward: new Reward('coins', 50),
            requirements: new QuestRequirements([
                'gathering' => new SkillProfile(
                    30,
                    ExperienceLevel::Beginner
                ),
            ])
        );

        $repository->save('player-1', $quest);

        $statement = $pdo->query(
            'SELECT * FROM player_quests'
        );

        $savedQuest = $statement->fetch(PDO::FETCH_ASSOC);

        self::assertSame('player-1', $savedQuest['player_id']);
        self::assertSame('collect', $savedQuest['action']);
        self::assertSame('apples', $savedQuest['target']);
        self::assertSame(10, (int) $savedQuest['quantity']);
        self::assertSame('old_orchard', $savedQuest['location']);
        self::assertSame('village_merchant', $savedQuest['destination']);
        self::assertSame('coins', $savedQuest['reward_type']);
        self::assertSame(50, (int) $savedQuest['reward_amount']);
        self::assertSame('new', $savedQuest['status']);
    }

    public function testItRestoresQuestFromDatabase(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec(
            file_get_contents(
                dirname(__DIR__, 4) . '/database/schema.sql'
            )
        );

        $repository = new SqliteQuestRepository(
            $pdo,
            $this->catalog
        );

        $quest = new Quest(
            action: 'collect',
            target: 'apples',
            quantity: 10,
            location: 'old_orchard',
            destination: 'village_merchant',
            reward: new Reward('coins', 50),
            requirements: $this->catalog->getTargetRequirements('apples')
        );

        $quest->accept();
        $quest->complete();

        $repository->save('player-1', $quest);

        $restoredQuests = $repository->findByPlayerId('player-1');

        self::assertCount(1, $restoredQuests);

        $restoredQuest = $restoredQuests[0];

        self::assertInstanceOf(Quest::class, $restoredQuest);
        self::assertSame('collect', $restoredQuest->getAction());
        self::assertSame('apples', $restoredQuest->getTarget());
        self::assertSame(10, $restoredQuest->getQuantity());
        self::assertSame(50, $restoredQuest->getReward()->getAmount());

        self::assertSame(
            QuestStatus::Completed,
            $restoredQuest->getStatus()
        );
    }

    public function testItUpdatesQuestStatus(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec(
            file_get_contents(
                dirname(__DIR__, 4) . '/database/schema.sql'
            )
        );

        $repository = new SqliteQuestRepository(
            $pdo,
            $this->catalog
        );

        $quest = new Quest(
            action: 'collect',
            target: 'apples',
            quantity: 10,
            location: 'old_orchard',
            destination: 'village_merchant',
            reward: new Reward('coins', 50),
            requirements: $this->catalog->getTargetRequirements('apples')
        );

        $repository->save('player-1', $quest);

        $quest->accept();

        $repository->update('player-1', $quest);

        $restoredQuests = $repository->findByPlayerId('player-1');

        self::assertCount(1, $restoredQuests);

        self::assertSame(
            QuestStatus::Active,
            $restoredQuests[0]->getStatus()
        );
    }

    public function testItClearsCompletedAndDroppedQuestsOnly(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec(
            file_get_contents(
                dirname(__DIR__, 4) . '/database/schema.sql'
            )
        );

        $repository = new SqliteQuestRepository(
            $pdo,
            $this->catalog
        );

        // Save three quests.
        $completedQuest = $this->createQuest(10);
        $completedQuest->accept();
        $completedQuest->complete();

        $droppedQuest = $this->createQuest(11);
        $droppedQuest->accept();
        $droppedQuest->drop();

        $activeQuest = $this->createQuest(12);
        $activeQuest->accept();

        $repository->save('player-1', $completedQuest);
        $repository->save('player-1', $droppedQuest);
        $repository->save('player-1', $activeQuest);

        $clearedCount = $repository->clearCompletedAndDropped('player-1');

        self::assertSame(2, $clearedCount);

        $remainingQuests = $repository->findByPlayerId('player-1');

        self::assertCount(1, $remainingQuests);

        self::assertSame(
            QuestStatus::Active,
            $remainingQuests[0]->getStatus()
        );
    }

    private function createQuest(int $quantity): Quest
    {
        return new Quest(
            action: 'collect',
            target: 'apples',
            quantity: $quantity,
            location: 'old_orchard',
            destination: 'village_merchant',
            reward: new Reward('coins', 50),
            requirements: $this->catalog->getTargetRequirements('apples')
        );
    }

    public function testClearingFinishedQuestDoesNotDeleteQuestHistory(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec(
            file_get_contents(
                dirname(__DIR__, 4) . '/database/schema.sql'
            )
        );

        $repository = new SqliteQuestRepository(
            $pdo,
            $this->catalog
        );

        $history = new SqliteQuestHistory($pdo);

        $quest = $this->createQuest(10);
        $signature = new QuestSignature($quest);

        // Record that the player has received this quest.
        $history->record('player-1', $signature);

        // Complete and persist the quest.
        $quest->accept();
        $quest->complete();

        $repository->save('player-1', $quest);

        // Clear completed quests from the visible list.
        $clearedCount = $repository->clearCompletedAndDropped('player-1');

        self::assertSame(1, $clearedCount);

        // The visible quest should be gone.
        self::assertCount(
            0,
            $repository->findByPlayerId('player-1')
        );

        // But its history must remain.
        self::assertTrue(
            $history->hasReceived('player-1', $signature)
        );
    }
}
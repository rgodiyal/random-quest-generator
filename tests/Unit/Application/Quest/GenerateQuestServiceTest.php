<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Application\Quest;

use DomainException;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Application\Quest\GenerateQuestService;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\Player;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestCombinationBuilder;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestCombinationSelector;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestComponentCatalog;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestFactory;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestGenerator;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestListPolicy;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\PdoTransactionManager;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteQuestHistory;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteQuestRepository;
use Rahul\RandomQuestGenerator\Infrastructure\Random\SeededRandomNumberGenerator;
use Rahul\RandomQuestGenerator\Infrastructure\Quest\JsonQuestComponentProvider;

final class GenerateQuestServiceTest extends TestCase
{
    private PDO $pdo;
    private QuestComponentCatalog $catalog;
    private SqliteQuestHistory $history;
    private SqliteQuestRepository $repository;
    private QuestGenerator $generator;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $root = dirname(__DIR__, 4);

        $this->pdo->exec(
            file_get_contents($root . '/database/schema.sql')
        );

        $provider = new JsonQuestComponentProvider(
            $root . '/data/quest-components.json'
        );

        $this->catalog = new QuestComponentCatalog($provider->load());

        $this->history = new SqliteQuestHistory($this->pdo);

        $this->repository = new SqliteQuestRepository(
            $this->pdo,
            $this->catalog
        );

        $random = new SeededRandomNumberGenerator(12345);

        $builder = new QuestCombinationBuilder($this->catalog);
        $selector = new QuestCombinationSelector($random);
        $factory = new QuestFactory($this->catalog, $random);

        $this->generator = new QuestGenerator(
            $builder,
            $selector,
            $factory,
            $this->history
        );
    }

    public function test_it_generates_and_persists_a_quest_with_history(): void
    {
        $service = $this->generateQuestService();

        $player = $this->createPlayer();

        $quest = $service->execute('player-1', $player);

        $signature = new QuestSignature($quest);

        self::assertSame('new', $quest->getStatus()->value);

        self::assertCount(
            1,
            $this->repository->findByPlayerId('player-1')
        );

        self::assertTrue(
            $this->history->hasReceived('player-1', $signature)
        );

        self::assertFalse($this->pdo->inTransaction());
    }

    public function test_it_rolls_back_quest_when_history_recording_fails(): void
    {
        $service = $this->generateQuestService();

        $player = $this->createPlayer();

        // Force history recording to fail using a SQLite trigger.
        $this->pdo->exec(
            "CREATE TRIGGER reject_quest_history
             BEFORE INSERT ON quest_history
             BEGIN
                 SELECT RAISE(ABORT, 'Simulated history failure');
             END"
        );

        try {
            $service->execute('player-1', $player);
            self::fail('Expected history recording to fail.');
        } catch (PDOException $exception) {
            self::assertStringContainsString(
                'Simulated history failure',
                $exception->getMessage()
            );
        }

        self::assertCount(
            0,
            $this->repository->findByPlayerId('player-1')
        );

        self::assertSame(
            0,
            (int) $this->pdo->query(
                'SELECT COUNT(*) FROM quest_history'
            )->fetchColumn()
        );

        self::assertFalse($this->pdo->inTransaction());
    }

    private function createPlayer(): Player
    {
        return new Player([
            'gathering' => new SkillProfile(100, ExperienceLevel::Expert),
            'combat' => new SkillProfile(100, ExperienceLevel::Expert),
        ]);
    }

    private function generateQuestService(): GenerateQuestService
    {
        $transactionManager = new PdoTransactionManager($this->pdo);

        return new GenerateQuestService(
            $transactionManager,
            $this->generator,
            $this->repository,
            $this->history,
            new QuestListPolicy()
        );
    }

    public function test_it_rejects_generation_when_quest_list_is_full(): void
    {
        // Arrange: create the existing test dependencies.
        $service = $this->generateQuestService();

        $player = $this->createPlayer();
        $playerId = 'player-1';

        // Insert 10 visible quests for the player.
        foreach (range(1,10) as $i) {
            $service->execute($playerId, $player);
        }

         try {
            $service->execute($playerId, $player);
            self::fail('Expected quest generation to be rejected.');
        } catch (DomainException $exception) {
            self::assertSame('Quest list is full.', $exception->getMessage());
        }

        self::assertCount(
            10,
            $this->repository->findByPlayerId($playerId)
        );

        self::assertSame(
            10,
            (int) $this->pdo->query(
                "SELECT COUNT(*) FROM quest_history WHERE player_id = 'player-1'"
            )->fetchColumn()
        );

        self::assertFalse($this->pdo->inTransaction());
    }
}

<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Integration;

use DomainException;
use PDO;
use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Application\Quest\AcceptQuestService;
use Rahul\RandomQuestGenerator\Application\Quest\ClearFinishedQuestsService;
use Rahul\RandomQuestGenerator\Application\Quest\CompleteQuestService;
use Rahul\RandomQuestGenerator\Application\Quest\DropQuestService;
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
use Rahul\RandomQuestGenerator\Domain\Quest\QuestStatus;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\PdoTransactionManager;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteQuestHistory;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\SqliteQuestRepository;
use Rahul\RandomQuestGenerator\Infrastructure\Random\SeededRandomNumberGenerator;
use Rahul\RandomQuestGenerator\Infrastructure\Quest\JsonQuestComponentProvider;

final class QuestLifecycleIntegrationTest extends TestCase
{
    private QuestListPolicy $questListPolicy;

    protected function setUp(): void
    {
        $this->questListPolicy = new QuestListPolicy();
    }

    public function test_complete_quest_lifecycle(): void
    {
        [
            $pdo,
            $history,
            $repository,
            $generateService,
            $acceptService,
            $completeService,
            ,
            $clearService,
        ] = $this->createDependencies();

        $player = $this->createPlayer();
        $playerId = 'player-1';

        // 1. Generate a quest.
        $quest = $generateService->execute($playerId, $player);

        $signature = new QuestSignature($quest);

        self::assertSame(QuestStatus::New, $quest->getStatus());
        self::assertCount(1, $repository->findByPlayerId($playerId));

        // 2. Accept the quest.
        $acceptService->execute($playerId, $signature);

        $activeQuest = $repository->findBySignature(
            $playerId,
            $signature
        );

        self::assertNotNull($activeQuest);
        self::assertSame(QuestStatus::Active, $activeQuest->getStatus());

        // 3. Complete the quest.
        $completeService->execute($playerId, $signature);

        $completedQuest = $repository->findBySignature(
            $playerId,
            $signature
        );

        self::assertNotNull($completedQuest);
        self::assertSame(QuestStatus::Completed, $completedQuest->getStatus());

        // 4. Clear completed quests.
        $clearedCount = $clearService->execute($playerId);

        self::assertSame(1, $clearedCount);
        self::assertCount(0, $repository->findByPlayerId($playerId));

        // 5. Verify permanent history.
        self::assertTrue(
            $history->hasReceived($playerId, $signature)
        );

        self::assertFalse($pdo->inTransaction());
    }

    public function test_player_cannot_accept_more_than_five_active_quests(): void
    {
        [
            ,
            ,
            $repository,
            $generateService,
            $acceptService,
        ] = $this->createDependencies();

        $player = $this->createPlayer();
        $playerId = 'player-1';

        $signatures = [];

        // 1. Generate six different quests.
        for ($i = 0; $i < 6; $i++) {
            $quest = $generateService->execute($playerId, $player);

            $signatures[] = new QuestSignature($quest);
        }

        self::assertCount(6, $repository->findByPlayerId($playerId));

        // 2. Accept the first five quests.
        for ($i = 0; $i < 5; $i++) {
            $acceptService->execute($playerId, $signatures[$i]);
        }

        // 3. Verify exactly five quests are active.
        $quests = $repository->findByPlayerId($playerId);

        $activeQuests = array_filter(
            $quests,
            fn ($quest) => $quest->getStatus() === QuestStatus::Active
        );

        self::assertCount(5, $activeQuests);

        // 4. Attempt to accept the sixth quest.
        try {
            $acceptService->execute($playerId, $signatures[5]);

            self::fail('Expected acceptance to be rejected.');
        } catch (DomainException $exception) {
            self::assertSame(
                'Maximum number of active quests reached.',
                $exception->getMessage()
            );
        }

        // 5. Verify the sixth quest remains new.
        $sixthQuest = $repository->findBySignature(
            $playerId,
            $signatures[5]
        );

        self::assertNotNull($sixthQuest);
        self::assertSame(QuestStatus::New, $sixthQuest->getStatus());

        // 6. Verify the active quest count is still five.
        $quests = $repository->findByPlayerId($playerId);

        $activeQuests = array_filter(
            $quests,
            fn ($quest) => $quest->getStatus() === QuestStatus::Active
        );

        self::assertCount(5, $activeQuests);
    }

    public function test_dropping_quest_frees_active_slot_but_preserves_visible_slot_and_history(): void
    {
        [
            ,
            $history,
            $repository,
            $generateService,
            $acceptService,
            ,
            $dropService,
            $clearService,
        ] = $this->createDependencies();

        $player = $this->createPlayer();
        $playerId = 'player-1';

        // 1. Generate six different quests.
        $signatures = [];

        for ($i = 0; $i < 6; $i++) {
            $quest = $generateService->execute($playerId, $player);

            $signatures[] = new QuestSignature($quest);
        }

        self::assertCount(6, $repository->findByPlayerId($playerId));

        // 2. Accept the first five quests.
        for ($i = 0; $i < 5; $i++) {
            $acceptService->execute($playerId, $signatures[$i]);
        }

        // 3. Drop the first active quest.
        $droppedSignature = $signatures[0];

        $dropService->execute($playerId, $droppedSignature);

        $droppedQuest = $repository->findBySignature(
            $playerId,
            $droppedSignature
        );

        self::assertNotNull($droppedQuest);
        self::assertSame(QuestStatus::Dropped, $droppedQuest->getStatus());

        // 4. Verify dropping does not remove the visible quest.
        self::assertCount(6, $repository->findByPlayerId($playerId));

        // 5. Verify only four quests remain active.
        $quests = $repository->findByPlayerId($playerId);

        $activeQuests = array_filter(
            $quests,
            fn ($quest) => $quest->getStatus() === QuestStatus::Active
        );

        self::assertCount(4, $activeQuests);

        // 6. Accept the sixth quest using the freed active slot.
        $acceptService->execute($playerId, $signatures[5]);

        $sixthQuest = $repository->findBySignature(
            $playerId,
            $signatures[5]
        );

        self::assertNotNull($sixthQuest);
        self::assertSame(QuestStatus::Active, $sixthQuest->getStatus());

        // 7. Verify the dropped quest cannot be accepted again.
        try {
            $acceptService->execute($playerId, $droppedSignature);

            self::fail('A dropped quest should not be accepted again.');
        } catch (DomainException) {
            self::assertSame(
                QuestStatus::Dropped,
                $repository->findBySignature(
                    $playerId,
                    $droppedSignature
                )->getStatus()
            );
        }

        // 8. Clear dropped quests.
        $clearedCount = $clearService->execute($playerId);

        self::assertSame(1, $clearedCount);

        // 9. Verify the dropped quest is no longer visible.
        self::assertCount(5, $repository->findByPlayerId($playerId));

        // 10. Verify its history still exists.
        self::assertTrue(
            $history->hasReceived($playerId, $droppedSignature)
        );
    }

    public function test_clearing_finished_quests_preserves_new_and_active_quests(): void
    {
        [
            ,
            $history,
            $repository,
            $generateService,
            $acceptService,
            $completeService,
            $dropService,
            $clearService,
        ] = $this->createDependencies();

        $player = $this->createPlayer();
        $playerId = 'player-1';

        // 1. Generate five different quests.
        $signatures = [];

        for ($i = 0; $i < 5; $i++) {
            $quest = $generateService->execute($playerId, $player);
            $signatures[] = new QuestSignature($quest);
        }

        self::assertCount(5, $repository->findByPlayerId($playerId));

        // 2. Accept the first three quests.
        for ($i = 0; $i < 3; $i++) {
            $acceptService->execute($playerId, $signatures[$i]);
        }

        // 3. Complete the first quest.
        $completeService->execute($playerId, $signatures[0]);

        // 4. Drop the second quest.
        $dropService->execute($playerId, $signatures[1]);

        // At this point:
        // Quest 1: Completed
        // Quest 2: Dropped
        // Quest 3: Active
        // Quest 4: New
        // Quest 5: New

        // 5. Clear completed and dropped quests.
        $clearedCount = $clearService->execute($playerId);

        self::assertSame(2, $clearedCount);

        // 6. Verify only three quests remain visible.
        $remainingQuests = $repository->findByPlayerId($playerId);

        self::assertCount(3, $remainingQuests);

        // 7. Verify the active quest remains.
        $activeQuest = $repository->findBySignature(
            $playerId,
            $signatures[2]
        );

        self::assertNotNull($activeQuest);
        self::assertSame(QuestStatus::Active, $activeQuest->getStatus());

        // 8. Verify both new quests remain.
        foreach ([3, 4] as $index) {
            $newQuest = $repository->findBySignature(
                $playerId,
                $signatures[$index]
            );

            self::assertNotNull($newQuest);
            self::assertSame(QuestStatus::New, $newQuest->getStatus());
        }

        // 9. Verify completed and dropped quests are no longer visible.
        self::assertNull(
            $repository->findBySignature($playerId, $signatures[0])
        );

        self::assertNull(
            $repository->findBySignature($playerId, $signatures[1])
        );

        // 10. Verify history is preserved for all five quests.
        foreach ($signatures as $signature) {
            self::assertTrue(
                $history->hasReceived($playerId, $signature)
            );
        }
    }

    private function createPlayer(): Player
    {
        return new Player([
            'gathering' => new SkillProfile(100, ExperienceLevel::Expert),
            'combat' => new SkillProfile(100, ExperienceLevel::Expert),
        ]);
    }

    private function createDependencies(): array
    {
        $root = dirname(__DIR__, 2);

        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $pdo->exec(
            file_get_contents($root . '/database/schema.sql')
        );

        $provider = new JsonQuestComponentProvider(
            $root . '/data/quest-components.json'
        );

        $catalog = new QuestComponentCatalog($provider->load());

        $random = new SeededRandomNumberGenerator(12345);

        $builder = new QuestCombinationBuilder($catalog);
        $selector = new QuestCombinationSelector($random);
        $factory = new QuestFactory($catalog, $random);

        $history = new SqliteQuestHistory($pdo);
        $repository = new SqliteQuestRepository($pdo, $catalog);

        $generator = new QuestGenerator(
            $builder,
            $selector,
            $factory,
            $history
        );

        $transactionManager = new PdoTransactionManager($pdo);

        $generateService = new GenerateQuestService(
            $transactionManager,
            $generator,
            $repository,
            $history,
            $this->questListPolicy
        );

        $acceptService = new AcceptQuestService(
            $repository,
            $this->questListPolicy
        );

        $dropService = new DropQuestService($repository);

        $completeService = new CompleteQuestService($repository);
        $clearService = new ClearFinishedQuestsService($repository);

        return [
            $pdo,
            $history,
            $repository,
            $generateService,
            $acceptService,
            $completeService,
            $dropService,
            $clearService,
        ];
    }
}

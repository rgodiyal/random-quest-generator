<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Application\Quest;

use DomainException;
use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Application\Quest\AcceptQuestService;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestListPolicy;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRepository;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRequirements;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestStatus;
use Rahul\RandomQuestGenerator\Domain\Quest\Reward;

final class AcceptQuestServiceTest extends TestCase
{
    private QuestListPolicy $questListPolicy;

    protected function setUp(): void
    {
        $this->questListPolicy = new QuestListPolicy();
    }

    public function testItAcceptsQuest(): void
    {
        $quest = $this->createQuest();
        $signature = new QuestSignature($quest);

        $repository = $this->createMock(QuestRepository::class);

        $repository
            ->expects(self::once())
            ->method('findBySignature')
            ->with('player-1', $signature)
            ->willReturn($quest);

        $repository
            ->expects(self::once())
            ->method('findByPlayerId')
            ->with('player-1')
            ->willReturn([]);

        $repository
            ->expects(self::once())
            ->method('update')
            ->with('player-1', $quest);

        $service = new AcceptQuestService(
            $repository,
            $this->questListPolicy
        );

        $service->execute('player-1', $signature);

        self::assertSame(
            QuestStatus::Active,
            $quest->getStatus()
        );
    }

    public function testItThrowsExceptionWhenQuestDoesNotExist(): void
    {
        $quest = $this->createQuest();
        $signature = new QuestSignature($quest);

        $repository = $this->createMock(QuestRepository::class);

        $repository
            ->expects(self::once())
            ->method('findBySignature')
            ->with('player-1', $signature)
            ->willReturn(null);

        $repository
            ->expects(self::never())
            ->method('update');

        $repository
            ->expects(self::never())
            ->method('findByPlayerId');

        $service = new AcceptQuestService(
            $repository,
            $this->questListPolicy
        );

        $this->expectException(DomainException::class);

        $service->execute('player-1', $signature);
    }

    public function testItRejectsAcceptanceWhenActiveQuestLimitIsReached(): void
    {
        $newQuest = $this->createQuest();
        $signature = new QuestSignature($newQuest);

        $activeQuests = [];

        for ($i = 0; $i < 5; $i++) {
            $quest = $this->createQuest();
            $quest->accept();

            $activeQuests[] = $quest;
        }

        $repository = $this->createMock(QuestRepository::class);

        $repository
            ->expects(self::once())
            ->method('findBySignature')
            ->with('player-1', $signature)
            ->willReturn($newQuest);

        $repository
            ->expects(self::once())
            ->method('findByPlayerId')
            ->with('player-1')
            ->willReturn([...$activeQuests, $newQuest]);

        $repository
            ->expects(self::never())
            ->method('update');

        $service = new AcceptQuestService(
            $repository,
            $this->questListPolicy
        );

        try {
            $service->execute('player-1', $signature);
            self::fail('Expected acceptance to be rejected.');
        } catch (DomainException $exception) {
            self::assertSame(
                'Maximum number of active quests reached.',
                $exception->getMessage()
            );
        }

        self::assertSame(
            QuestStatus::New,
            $newQuest->getStatus()
        );
    }

    private function createQuest(): Quest
    {
        return new Quest(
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
    }
}

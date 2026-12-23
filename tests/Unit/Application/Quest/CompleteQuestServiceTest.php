<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Application\Quest;

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Application\Quest\CompleteQuestService;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRepository;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRequirements;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestStatus;
use Rahul\RandomQuestGenerator\Domain\Quest\Reward;

final class CompleteQuestServiceTest extends TestCase
{
    public function testItCompletesActiveQuest(): void
    {
        $quest = $this->createQuest();
        $quest->accept();

        $signature = new QuestSignature($quest);

        $repository = $this->createMock(QuestRepository::class);

        $repository
            ->expects(self::once())
            ->method('findBySignature')
            ->with('player-1', $signature)
            ->willReturn($quest);

        $repository
            ->expects(self::once())
            ->method('update')
            ->with('player-1', $quest);

        $service = new CompleteQuestService($repository);

        $service->execute('player-1', $signature);

        self::assertSame(
            QuestStatus::Completed,
            $quest->getStatus()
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
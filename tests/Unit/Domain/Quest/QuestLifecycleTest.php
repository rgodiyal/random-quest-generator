<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Domain\Quest;

use DomainException;
use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRequirements;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestStatus;
use Rahul\RandomQuestGenerator\Domain\Quest\Reward;

final class QuestLifecycleTest extends TestCase
{
    public function test_new_quest_starts_with_new_status(): void
    {
        $quest = $this->createQuest();

        $this->assertSame(QuestStatus::New, $quest->getStatus());
    }

    public function test_new_quest_can_be_accepted(): void
    {
        $quest = $this->createQuest();

        $quest->accept();

        $this->assertSame(QuestStatus::Active, $quest->getStatus());
    }

    public function test_active_quest_can_be_completed(): void
    {
        $quest = $this->createQuest();

        $quest->accept();
        $quest->complete();

        $this->assertSame(QuestStatus::Completed, $quest->getStatus());
    }

    public function test_active_quest_can_be_dropped(): void
    {
        $quest = $this->createQuest();

        $quest->accept();
        $quest->drop();

        $this->assertSame(QuestStatus::Dropped, $quest->getStatus());
    }

    public function test_new_quest_cannot_be_completed(): void
    {
        $quest = $this->createQuest();

        $this->expectException(DomainException::class);

        $quest->complete();
    }

    public function test_completed_quest_cannot_be_accepted_again(): void
    {
        $quest = $this->createQuest();

        $quest->accept();
        $quest->complete();

        $this->expectException(DomainException::class);

        $quest->accept();
    }

    public function test_dropped_quest_cannot_be_completed(): void
    {
        $quest = $this->createQuest();

        $quest->accept();
        $quest->drop();

        $this->expectException(DomainException::class);

        $quest->complete();
    }

    private function createQuest(): Quest
    {
        return new Quest(
            'collect',
            'apples',
            10,
            'old_orchard',
            'village_merchant',
            new Reward('coins', 50),
            new QuestRequirements([
                'gathering' => new SkillProfile(
                    30,
                    ExperienceLevel::Beginner
                ),
            ])
        );
    }

    public function testItCanReconstituteQuestWithPersistedStatus(): void
    {
        $quest = Quest::reconstitute(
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
            ]),
            status: QuestStatus::Completed
        );

        self::assertSame(
            QuestStatus::Completed,
            $quest->getStatus()
        );
    }
}

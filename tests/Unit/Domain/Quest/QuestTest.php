<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\Player;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRequirements;
use Rahul\RandomQuestGenerator\Domain\Quest\Reward;

final class QuestTest extends TestCase
{
    public function test_it_creates_a_valid_quest(): void
    {
        $reward = $this->createReward();

        $quest = new Quest(
            'collect',
            'apples',
            10,
            'old_orchard',
            'village_merchant',
            $reward,
            $this->createQuestRequirements()
        );

        $this->assertSame('collect', $quest->getAction());
        $this->assertSame('apples', $quest->getTarget());
        $this->assertSame(10, $quest->getQuantity());
        $this->assertSame('old_orchard', $quest->getLocation());
        $this->assertSame('village_merchant', $quest->getDestination());
        $this->assertSame($reward, $quest->getReward());
    }

    public function test_it_rejects_invalid_quantity(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Quest(
            'collect',
            'apples',
            0,
            'old_orchard',
            'village_merchant',
            $this->createReward(),
            $this->createQuestRequirements()
        );
    }

    public function test_it_rejects_empty_action(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Quest(
            '',
            'apples',
            10,
            'old_orchard',
            'village_merchant',
            $this->createReward(),
            $this->createQuestRequirements()
        );
    }

    public function test_quest_is_available_to_eligible_player(): void
    {
        $player = new Player([
            'gathering' => new SkillProfile(
                50,
                ExperienceLevel::Intermediate
            ),
        ]);

        $quest = $this->createQuest();

        $this->assertTrue($quest->isAvailableTo($player));
    }

    public function test_quest_is_not_available_to_ineligible_player(): void
    {
        $player = new Player([
            'gathering' => new SkillProfile(
                10,
                ExperienceLevel::Beginner
            ),
        ]);

        $quest = $this->createQuest();

        $this->assertFalse($quest->isAvailableTo($player));
    }

    private function createQuest(): Quest
    {
        return new Quest(
            'collect',
            'apples',
            10,
            'old_orchard',
            'village_merchant',
            $this->createReward(),
            $this->createQuestRequirements()
        );
    }

    private function createReward(): Reward
    {
        return new Reward('coins', 50);
    }

    private function createQuestRequirements(): QuestRequirements
    {
        return new QuestRequirements([
            'gathering' => new SkillProfile(
                30,
                ExperienceLevel::Beginner
            ),
        ]);
    }
}

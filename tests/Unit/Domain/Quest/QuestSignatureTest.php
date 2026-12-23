<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Domain\Quest;

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRequirements;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Domain\Quest\Reward;

final class QuestSignatureTest extends TestCase
{
    public function test_same_quest_produces_same_signature(): void
    {
        $first = $this->createQuest();
        $second = $this->createQuest();

        $this->assertSame(
            (new QuestSignature($first))->getHash(),
            (new QuestSignature($second))->getHash()
        );
    }

    public function test_case_differences_do_not_change_signature(): void
    {
        $first = $this->createQuest(action: 'Collect');
        $second = $this->createQuest(action: 'collect');

        $this->assertSame(
            (new QuestSignature($first))->getHash(),
            (new QuestSignature($second))->getHash()
        );
    }

    public function test_different_quantity_produces_different_signature(): void
    {
        $first = $this->createQuest(quantity: 10);
        $second = $this->createQuest(quantity: 20);

        $this->assertNotSame(
            (new QuestSignature($first))->getHash(),
            (new QuestSignature($second))->getHash()
        );
    }

    public function test_different_reward_type_produces_different_signature(): void
    {
        $first = $this->createQuest(rewardType: 'coins');
        $second = $this->createQuest(rewardType: 'gems');

        $this->assertFalse(
            (new QuestSignature($first))->equals(
                new QuestSignature($second)
            )
        );
    }

    public function test_different_reward_amount_produces_different_signature(): void
    {
        $first = $this->createQuest(rewardAmount: 50);
        $second = $this->createQuest(rewardAmount: 100);

        $this->assertFalse(
            (new QuestSignature($first))->equals(
                new QuestSignature($second)
            )
        );
    }

    public function test_different_location_produces_different_signature(): void
    {
        $first = $this->createQuest(location: 'old_orchard');
        $second = $this->createQuest(location: 'dark_forest');

        $this->assertFalse(
            (new QuestSignature($first))->equals(
                new QuestSignature($second)
            )
        );
    }

    public function test_different_destination_produces_different_signature(): void
    {
        $first = $this->createQuest(destination: 'village_merchant');
        $second = $this->createQuest(destination: 'blacksmith');

        $this->assertFalse(
            (new QuestSignature($first))->equals(
                new QuestSignature($second)
            )
        );
    }

    public function test_different_target_produces_different_signature(): void
    {
        $first = $this->createQuest(target: 'apples');
        $second = $this->createQuest(target: 'iron_ore');

        $this->assertFalse(
            (new QuestSignature($first))->equals(
                new QuestSignature($second)
            )
        );
    }

    private function createQuest(
        string $action = 'collect',
        string $target = 'apples',
        int $quantity = 10,
        string $location = 'old_orchard',
        string $destination = 'village_merchant',
        string $rewardType = 'coins',
        int $rewardAmount = 50
    ): Quest {
        return new Quest(
            $action,
            $target,
            $quantity,
            $location,
            $destination,
            new Reward($rewardType, $rewardAmount),
            new QuestRequirements([
                'gathering' => new SkillProfile(
                    30,
                    ExperienceLevel::Advanced
                ),
            ])
        );
    }
}

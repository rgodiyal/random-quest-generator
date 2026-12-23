<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Domain\Quest;

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\Player;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRequirements;

final class QuestRequirementsTest extends TestCase
{
    public function test_player_qualifies_when_all_requirements_are_met(): void
    {
        $player = new Player([
            'gathering' => new SkillProfile(50, ExperienceLevel::Intermediate),
            'combat' => new SkillProfile(80, ExperienceLevel::Advanced),
        ]);

        $requirements = $this->createRequirements();

        $this->assertTrue($requirements->isSatisfiedBy($player));
    }

    public function test_player_does_not_qualify_when_knowledge_is_insufficient(): void
    {
        $player = new Player([
            'gathering' => new SkillProfile(20, ExperienceLevel::Expert),
            'combat' => new SkillProfile(80, ExperienceLevel::Advanced),
        ]);

        $requirements = $this->createRequirements();

        $this->assertFalse($requirements->isSatisfiedBy($player));
    }

    public function test_player_does_not_qualify_when_experience_is_insufficient(): void
    {
        $player = new Player([
            'gathering' => new SkillProfile(90, ExperienceLevel::Beginner),
            'combat' => new SkillProfile(80, ExperienceLevel::Beginner),
        ]);

        $requirements = $this->createRequirements();

        $this->assertFalse($requirements->isSatisfiedBy($player));
    }

    public function test_player_does_not_qualify_when_a_required_skill_is_missing(): void
    {
        $player = new Player([
            'gathering' => new SkillProfile(50, ExperienceLevel::Intermediate),
        ]);

        $requirements = $this->createRequirements();

        $this->assertFalse($requirements->isSatisfiedBy($player));
    }

    public function test_player_qualifies_when_values_exactly_match_requirements(): void
    {
        $player = new Player([
            'gathering' => new SkillProfile(30, ExperienceLevel::Beginner),
            'combat' => new SkillProfile(60, ExperienceLevel::Intermediate),
        ]);

        $requirements = $this->createRequirements();

        $this->assertTrue($requirements->isSatisfiedBy($player));
    }

    private function createRequirements(): QuestRequirements
    {
        return new QuestRequirements([
            'gathering' => new SkillProfile(30, ExperienceLevel::Beginner),
            'combat' => new SkillProfile(60, ExperienceLevel::Intermediate)
        ]);
    }
}

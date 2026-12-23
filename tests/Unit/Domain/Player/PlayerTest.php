<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\Player;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;

final class PlayerTest extends TestCase
{
    public function test_it_creates_a_player_with_multiple_skills(): void
    {
        $player = new Player([
            'combat' => new SkillProfile(85, ExperienceLevel::Intermediate),
            'gathering' => new SkillProfile(30, ExperienceLevel::Beginner),
        ]);

        $this->assertTrue($player->hasSkill('combat'));
        $this->assertTrue($player->hasSkill('gathering'));
    }

    public function test_it_returns_skill_profile(): void
    {
        $player = new Player([
            'combat' => new SkillProfile(85, ExperienceLevel::Intermediate),
        ]);

        $profile = $player->getSkillProfile('combat');

        $this->assertInstanceOf(SkillProfile::class, $profile);
        $this->assertSame(85, $profile->getKnowledge());
    }

    public function test_it_returns_null_for_unknown_skill(): void
    {
        $player = new Player([]);

        $this->assertNull($player->getSkillProfile('fishing'));
        $this->assertFalse($player->hasSkill('fishing'));
    }
}
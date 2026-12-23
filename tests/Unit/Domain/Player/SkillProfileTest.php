<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;

final class SkillProfileTest extends TestCase
{
    public function test_it_creates_a_valid_skill_profile(): void
    {
        $profile = new SkillProfile(85, ExperienceLevel::Intermediate);

        $this->assertSame(85, $profile->getKnowledge());
        $this->assertSame(ExperienceLevel::Intermediate, $profile->getExperience());
    }

    public function test_it_rejects_knowledge_below_zero(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new SkillProfile(-1, ExperienceLevel::Beginner);
    }

    public function test_it_rejects_knowledge_above_100(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SkillProfile(101, ExperienceLevel::Beginner);
    }

    public function test_it_accepts_boundary_knowledge_values(): void
    {
        $this->assertSame(
            0,
            (new SkillProfile(0, ExperienceLevel::Beginner))->getKnowledge()
        );

        $this->assertSame(
            100,
            (new SkillProfile(100, ExperienceLevel::Expert))->getKnowledge()
        );
    }
}
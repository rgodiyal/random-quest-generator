<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Player;

use InvalidArgumentException;

final readonly class SkillProfile
{
    public function __construct(
        private int $knowledge,
        private ExperienceLevel $experienceLevel
    ) {
        if ($knowledge < 0 || $knowledge > 100) {
            throw new InvalidArgumentException('Knowledge must be between 0 and 100.');
        }
    }

    public function getKnowledge(): int
    {
        return $this->knowledge;
    }

    public function getExperience(): ExperienceLevel
    {
        return $this->experienceLevel;
    }
}
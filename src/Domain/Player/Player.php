<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Player;

use InvalidArgumentException;

final readonly class Player
{
    /**
     * @param array<string, SkillProfile> $skills
     */
    public function __construct(
        private array $skills
    ) {
        foreach ($skills as $category => $profile) {
            if (!is_string($category) || trim($category) === '') {
                throw new InvalidArgumentException("Skill category must be a non-empty string.");
            }

            if (!$profile instanceof SkillProfile) {
                throw new InvalidArgumentException("Every skill must have a valid SkillProfile.");
            }
        }
    }

    public function getSkillProfile(string $category): ?SkillProfile
    {
        return $this->skills[$category] ?? null;
    }

    public function hasSkill(string $category): bool
    {
        return isset($this->skills[$category]);
    }
}
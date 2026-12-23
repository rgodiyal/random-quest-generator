<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

use InvalidArgumentException;
use Rahul\RandomQuestGenerator\Domain\Player\Player;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;

final readonly class QuestRequirements
{
    /**
     * @param array<string, SkillProfile> $requirements
     */
    public function __construct(
        private array $requirements
    ) {
        foreach ($requirements as $category => $profile) {
            if (!is_string($category) || trim($category) === '') {
                throw new InvalidArgumentException(
                    'Skill category cannot be empty.'
                );
            }

            if (!$profile instanceof SkillProfile) {
                throw new InvalidArgumentException(
                    'Every requirement must be a valid SkillProfile.'
                );
            }
        }
    }

    public function isSatisfiedBy(Player $player): bool
    {
        foreach ($this->requirements as $category => $requiredProfile) {
            $playerProfile = $player->getSkillProfile($category);

            if ($playerProfile === null) {
                return false;
            }

            if (
                $playerProfile->getKnowledge() <
                $requiredProfile->getKnowledge()
            ) {
                return false;
            }

            if (
                $playerProfile->getExperience()->value <
                $requiredProfile->getExperience()->value
            ) {
                return false;
            }
        }

        return true;
    }
}

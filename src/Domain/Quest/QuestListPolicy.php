<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

use DomainException;
use InvalidArgumentException;

final readonly class QuestListPolicy
{
    public function __construct(
        private int $maxActiveQuests = 5,
        private int $maxVisibleQuests = 10
    ) {
        if ($maxActiveQuests <= 0 || $maxVisibleQuests <= 0) {
            throw new InvalidArgumentException(
                'Quest limits must be greater than zero.'
            );
        }

        if ($maxActiveQuests > $maxVisibleQuests) {
            throw new InvalidArgumentException(
                'Maximum active quests cannot exceed maximum visible quests.'
            );
        }
    }

    public function assertCanAddQuest(int $visibleQuestCount): void
    {
        if ($visibleQuestCount < 0) {
            throw new InvalidArgumentException(
                'Visible quest count cannot be negative.'
            );
        }

        if ($visibleQuestCount >= $this->maxVisibleQuests) {
            throw new DomainException('Quest list is full.');
        }
    }

    public function assertCanAcceptQuest(int $activeQuestCount): void
    {
        if ($activeQuestCount < 0) {
            throw new InvalidArgumentException(
                'Active quest count cannot be negative.'
            );
        }

        if ($activeQuestCount >= $this->maxActiveQuests) {
            throw new DomainException(
                'Maximum number of active quests reached.'
            );
        }
    }
}

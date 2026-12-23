<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

use DomainException;
use Rahul\RandomQuestGenerator\Domain\Random\RandomNumberGenerator;

final readonly class QuestCombinationSelector
{
    public function __construct(
        private RandomNumberGenerator $random
    ) {
    }

    public function select(array $combinations): array
    {
        if ($combinations === []) {
            throw new DomainException(
                'Cannot select from an empty combination list.'
            );
        }

        $index = $this->random->getInt(
            0,
            count($combinations) - 1
        );

        return $combinations[$index];
    }

    public function selectIndex(int $count): int
    {
        if ($count <= 0) {
            throw new DomainException(
                'Cannot select from an empty candidate list.'
            );
        }

        return $this->random->getInt(0, $count - 1);
    }
}

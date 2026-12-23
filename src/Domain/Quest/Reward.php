<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

use InvalidArgumentException;

final readonly class Reward
{
    private string $type;

    public function __construct(
        string $type,
        private int $amount
    ) {
        $type = strtolower(trim($type));

        if ($type === '') {
            throw new InvalidArgumentException(
                'Reward type cannot be empty.'
            );
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException(
                'Reward amount must be greater than zero.'
            );
        }

        $this->type = $type;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }
}

<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Infrastructure\Random;

use Random\Engine\Mt19937;
use Random\Randomizer;
use Rahul\RandomQuestGenerator\Domain\Random\RandomNumberGenerator;

final class SeededRandomNumberGenerator implements RandomNumberGenerator
{
    private Randomizer $randomizer;

    public function __construct(int $seed)
    {
        $this->randomizer = new Randomizer(
            new Mt19937($seed)
        );
    }

    public function getInt(int $min, int $max): int
    {
        return $this->randomizer->getInt($min, $max);
    }
}

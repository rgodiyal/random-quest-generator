<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Random;

interface RandomNumberGenerator
{
    public function getInt(int $min, int $max): int;
}

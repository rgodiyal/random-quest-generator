<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Player;

use InvalidArgumentException;

enum ExperienceLevel: int
{
    case Beginner = 1;
    case Intermediate = 2;
    case Advanced = 3;
    case Expert = 4;

    public static function fromName(string $name): self
    {
        return match (strtolower(trim($name))) {
            'beginner' => self::Beginner,
            'intermediate' => self::Intermediate,
            'advanced' => self::Advanced,
            'expert' => self::Expert,
            default => throw new InvalidArgumentException(
                "Unknown experience level: {$name}"
            ),
        };
    }
}
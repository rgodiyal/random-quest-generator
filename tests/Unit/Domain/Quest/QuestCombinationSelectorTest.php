<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Domain\Quest;

use DomainException;
use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestCombinationSelector;
use Rahul\RandomQuestGenerator\Domain\Random\RandomNumberGenerator;
use Rahul\RandomQuestGenerator\Infrastructure\Random\SeededRandomNumberGenerator;

final class QuestCombinationSelectorTest extends TestCase
{
    public function test_it_selects_a_combination_using_random_index(): void
    {
        $random = new class implements RandomNumberGenerator {
            public function getInt(int $min, int $max): int
            {
                return 1;
            }
        };

        $selector = new QuestCombinationSelector($random);

        $combinations = [
            ['action' => 'collect', 'target' => 'apples'],
            ['action' => 'defeat', 'target' => 'wolves'],
            ['action' => 'gather', 'target' => 'herbs'],
        ];

        self::assertSame(
            $combinations[1],
            $selector->select($combinations)
        );
    }

    public function test_it_throws_exception_when_no_combinations_exist(): void
    {
        $random = new SeededRandomNumberGenerator(123);

        $selector = new QuestCombinationSelector($random);

        $this->expectException(DomainException::class);

        $selector->select([]);
    }

    public function test_same_seed_produces_same_selection(): void
    {
        $combinations = [
            ['action' => 'collect', 'target' => 'apples'],
            ['action' => 'defeat', 'target' => 'wolves'],
            ['action' => 'gather', 'target' => 'herbs'],
        ];

        $selector1 = new QuestCombinationSelector(
            new SeededRandomNumberGenerator(12345)
        );

        $selector2 = new QuestCombinationSelector(
            new SeededRandomNumberGenerator(12345)
        );

        self::assertSame(
            $selector1->select($combinations),
            $selector2->select($combinations)
        );
    }
}

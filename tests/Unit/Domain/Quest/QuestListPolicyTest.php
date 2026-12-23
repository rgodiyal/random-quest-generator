<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Domain\Quest;

use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestListPolicy;

final class QuestListPolicyTest extends TestCase
{
    public function test_it_allows_adding_when_visible_count_below_max(): void
    {
        $policy = new QuestListPolicy();

         try {
            $policy->assertCanAddQuest(5);
            self::assertTrue(true);
        } catch (\Throwable $exception) {
            self::fail('Expected adding a quest to be allowed.');
        }
    }

    public function test_it_rejects_adding_when_visible_count_equals_to_max(): void
    {
        $policy = new QuestListPolicy();

        $this->expectException(DomainException::class);

        $policy->assertCanAddQuest(10);
    }

    public function test_it_allows_accepting_when_active_count_below_max(): void
    {
        $policy = new QuestListPolicy();

         try {
            $policy->assertCanAcceptQuest(4);
            self::assertTrue(true);
        } catch (\Throwable $exception) {
            self::fail('Expected accepting a quest to be allowed.');
        }
    }

    public function test_it_rejects_accepting_when_active_count_equals_to_max(): void
    {
        $policy = new QuestListPolicy();

        $this->expectException(DomainException::class);

        $policy->assertCanAcceptQuest(5);
    }

    public function test_it_rejects_invalid_limits(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new QuestListPolicy(10, 5);
    }

    public function test_it_rejects_negative_visible_count(): void
    {
        $policy = new QuestListPolicy();

        $this->expectException(InvalidArgumentException::class);

        $policy->assertCanAddQuest(-1);
    }

    public function test_it_rejects_negative_active_count(): void
    {
        $policy = new QuestListPolicy();

        $this->expectException(InvalidArgumentException::class);

        $policy->assertCanAcceptQuest(-1);
    }
}
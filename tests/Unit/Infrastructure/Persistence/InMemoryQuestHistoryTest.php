<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Infrastructure\Persistence;

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRequirements;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Domain\Quest\Reward;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\InMemoryQuestHistory;

final class InMemoryQuestHistoryTest extends TestCase
{
    public function test_it_records_a_quest_for_a_player(): void
    {
        $history = new InMemoryQuestHistory();

        $signature = new QuestSignature($this->createQuest());

        $history->record('player-1', $signature);

        self::assertTrue(
            $history->hasReceived('player-1', $signature)
        );
    }

    public function test_different_players_have_separate_histories(): void
    {
        $history = new InMemoryQuestHistory();

        $signature = new QuestSignature($this->createQuest());

        $history->record('player-1', $signature);

        self::assertTrue(
            $history->hasReceived('player-1', $signature)
        );

        self::assertFalse(
            $history->hasReceived('player-2', $signature)
        );
    }

    public function test_unrecorded_quest_is_not_in_history(): void
    {
        $history = new InMemoryQuestHistory();

        $signature = new QuestSignature($this->createQuest());

        self::assertFalse(
            $history->hasReceived('player-1', $signature)
        );
    }

    private function createQuest(): Quest
    {
        return new Quest(
            'collect',
            'apples',
            10,
            'old_orchard',
            'village_merchant',
            new Reward('coins', 50),
            new QuestRequirements([
                'gathering' => new SkillProfile(
                    30,
                    ExperienceLevel::Beginner
                ),
            ])
        );
    }
}

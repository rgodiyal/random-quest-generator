<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Domain\Quest;

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\Player;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestCombinationBuilder;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestCombinationSelector;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestComponentCatalog;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestFactory;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestGenerator;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestStatus;
use Rahul\RandomQuestGenerator\Domain\Quest\Reward;
use Rahul\RandomQuestGenerator\Infrastructure\Persistence\InMemoryQuestHistory;
use Rahul\RandomQuestGenerator\Infrastructure\Quest\JsonQuestComponentProvider;
use Rahul\RandomQuestGenerator\Infrastructure\Random\SeededRandomNumberGenerator;

final class QuestGeneratorTest extends TestCase
{
    public function test_it_generates_a_valid_quest_combination(): void
    {
        $filePath = dirname(__DIR__, 4) . '/data/quest-components.json';

        $data = json_decode(
            file_get_contents($filePath),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $catalog = new QuestComponentCatalog($data);

        $builder = new QuestCombinationBuilder($catalog);

        $random = new SeededRandomNumberGenerator(12345);

        $selector = new QuestCombinationSelector($random);

        $factory = new QuestFactory($catalog, $random);

        $history = new InMemoryQuestHistory();

        $generator = new QuestGenerator($builder, $selector, $factory, $history);

        $player = new Player([
            'gathering' => new SkillProfile(100, ExperienceLevel::Expert),
            'combat' => new SkillProfile(100, ExperienceLevel::Expert),
        ]);

        $quest = $generator->generate('player-1', $player);

        self::assertInstanceOf(Quest::class, $quest);

        self::assertNotEmpty($quest->getAction());
        self::assertNotEmpty($quest->getTarget());

        self::assertGreaterThan(0, $quest->getQuantity());

        self::assertInstanceOf(
            Reward::class,
            $quest->getReward()
        );

        self::assertSame(
            QuestStatus::New,
            $quest->getStatus()
        );

        self::assertTrue(
            $quest->isAvailableTo($player)
        );
    }

    public function test_it_does_not_record_generated_quest_in_player_history(): void
    {
        $filePath = dirname(__DIR__, 4) . '/data/quest-components.json';

        $provider = new JsonQuestComponentProvider($filePath);
        $catalog = new QuestComponentCatalog($provider->load());

        $random = new SeededRandomNumberGenerator(12345);

        $builder = new QuestCombinationBuilder($catalog);
        $selector = new QuestCombinationSelector($random);
        $factory = new QuestFactory($catalog, $random);
        $history = new InMemoryQuestHistory();

        $generator = new QuestGenerator(
            $builder,
            $selector,
            $factory,
            $history
        );

        $player = new Player([
            'gathering' => new SkillProfile(100, ExperienceLevel::Expert),
            'combat' => new SkillProfile(100, ExperienceLevel::Expert),
        ]);

        $quest = $generator->generate('player-1', $player);

        $signature = new QuestSignature($quest);

        self::assertFalse(
            $history->hasReceived('player-1', $signature)
        );
    }
}

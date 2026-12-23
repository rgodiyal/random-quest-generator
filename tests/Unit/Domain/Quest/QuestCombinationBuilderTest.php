<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Domain\Quest;

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\Player;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestCombinationBuilder;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestComponentCatalog;
use Rahul\RandomQuestGenerator\Infrastructure\Quest\JsonQuestComponentProvider;

final class QuestCombinationBuilderTest extends TestCase
{
    public function test_it_builds_only_valid_combinations(): void
    {
        $filePath = dirname(__DIR__, 4) . '/data/quest-components.json';

        $provider = new JsonQuestComponentProvider($filePath);

        $catalog = new QuestComponentCatalog($provider->load());

        $builder = new QuestCombinationBuilder($catalog);

        $player = new Player([
            'gathering' => new SkillProfile(100, ExperienceLevel::Expert),
            'combat' => new SkillProfile(100, ExperienceLevel::Expert),
        ]);

        $combinations = $builder->build($player);

        self::assertCount(5, $combinations);

        self::assertContains([
            'action' => 'collect',
            'target' => 'apples',
            'location' => 'old_orchard',
            'destination' => 'village_merchant',
        ], $combinations);

        self::assertNotContains([
            'action' => 'collect',
            'target' => 'apples',
            'location' => 'dark_forest',
            'destination' => 'blacksmith',
        ], $combinations);
    }

    public function test_it_excludes_quests_the_player_is_not_qualified_for(): void
    {
        $filePath = dirname(__DIR__, 4) . '/data/quest-components.json';

        $provider = new JsonQuestComponentProvider($filePath);
        $catalog = new QuestComponentCatalog($provider->load());
        $builder = new QuestCombinationBuilder($catalog);

        $player = new Player([
            'gathering' => new SkillProfile(
                30,
                ExperienceLevel::Beginner
            ),
        ]);

        $combinations = $builder->build($player);

        self::assertCount(2, $combinations);

        foreach ($combinations as $combination) {
            self::assertContains(
                $combination['target'],
                ['apples', 'healing_herbs']
            );
        }
    }
}

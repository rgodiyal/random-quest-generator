<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Domain\Quest;

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Player\ExperienceLevel;
use Rahul\RandomQuestGenerator\Domain\Player\Player;
use Rahul\RandomQuestGenerator\Domain\Player\SkillProfile;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestComponentCatalog;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRequirements;
use Rahul\RandomQuestGenerator\Infrastructure\Quest\JsonQuestComponentProvider;

final class QuestComponentCatalogTest extends TestCase
{
    public function test_it_returns_all_available_actions(): void
    {
        $data = $this->createQuestComponentCatalog();

        $this->assertSame(['collect', 'defeat', 'gather'], $data->getActions());
    }

    public function test_it_returns_allowed_targets(): void
    {
        $data = $this->createQuestComponentCatalog();

        $this->assertSame(['apples', 'iron_ore'], $data->getAllowedTargets('collect'));
    }

    public function test_it_returns_allowed_locations(): void
    {
        $data = $this->createQuestComponentCatalog();

        $this->assertSame(['old_orchard'], $data->getAllowedLocations('apples'));
    }

    public function test_it_returns_target_requirements(): void
    {
        $catalog = $this->createQuestComponentCatalog();

        $requirements = $catalog->getTargetRequirements('apples');

        self::assertInstanceOf(QuestRequirements::class, $requirements);

        $player = new Player([
            'gathering' => new SkillProfile(
                30,
                ExperienceLevel::Beginner
            ),
        ]);

        self::assertTrue($requirements->isSatisfiedBy($player));
    }

    private function getQuestComponents(): array
    {
        $filePath = dirname(__DIR__, 4) . '/data/quest-components.json';

        $provider = new JsonQuestComponentProvider($filePath);

        return $provider->load();
    }

    private function createQuestComponentCatalog(): QuestComponentCatalog
    {
        return new QuestComponentCatalog($this->getQuestComponents());
    }
}
<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Domain\Quest;

use Override;
use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestComponentCatalog;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestFactory;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Infrastructure\Random\SeededRandomNumberGenerator;

final class QuestFactoryTest extends TestCase
{
    private QuestFactory $factory;

    protected function setUp(): void
    {
        $filePath = dirname(__DIR__, 4) . '/data/quest-components.json';

        $data = json_decode(
            file_get_contents($filePath),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $catalog = new QuestComponentCatalog($data);

        $random = new SeededRandomNumberGenerator(12345);

        $this->factory = new QuestFactory($catalog, $random);
    }

    public function test_it_creates_all_valid_quest_variants(): void
    {
        $combination = [
            'action' => 'collect',
            'target' => 'apples',
            'location' => 'old_orchard',
            'destination' => 'village_merchant',
        ];

        $quests = $this->factory->createAll($combination);

        $this->assertCount(341, $quests);

        foreach ($quests as $quest) {
            $this->assertSame('collect', $quest->getAction());
            $this->assertSame('apples', $quest->getTarget());
            $this->assertSame('old_orchard', $quest->getLocation());
            $this->assertSame('village_merchant', $quest->getDestination());

            $this->assertContains(
                $quest->getQuantity(),
                range(5, 15)
            );

            $this->assertSame('coins', $quest->getReward()->getType());

            $this->assertContains(
                $quest->getReward()->getAmount(),
                range(20, 50)
            );
        }
    }

    public function test_it_creates_unique_quest_signatures(): void
    {
        $combination = [
            'action' => 'collect',
            'target' => 'apples',
            'location' => 'old_orchard',
            'destination' => 'village_merchant',
        ];

        $quests = $this->factory->createAll($combination);

        $signatures = array_map(
            fn ($quest) => (new QuestSignature($quest))->getHash(),
            $quests
        );

        $this->assertCount(
            count($signatures),
            array_unique($signatures)
        );
    }
}
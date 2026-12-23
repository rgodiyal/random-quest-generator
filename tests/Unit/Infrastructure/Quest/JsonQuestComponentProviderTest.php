<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Infrastructure\Quest;

use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Infrastructure\Quest\JsonQuestComponentProvider;

final class JsonQuestComponentProviderTest extends TestCase
{
    public function test_it_loads_quest_components_from_json(): void
    {
        $filePath = dirname(__DIR__, 4) . '/data/quest-components.json';

        $provider = new JsonQuestComponentProvider($filePath);

        $data = $provider->load();

        self::assertArrayHasKey('actions', $data);
        self::assertArrayHasKey('targets', $data);
        self::assertArrayHasKey('locations', $data);
        self::assertArrayHasKey('destinations', $data);

        self::assertContains(
            'apples',
            $data['actions']['collect']['allowed_targets']
        );
    }
}

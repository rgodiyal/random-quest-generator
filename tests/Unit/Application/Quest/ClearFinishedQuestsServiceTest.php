<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Tests\Unit\Application\Quest;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Rahul\RandomQuestGenerator\Application\Quest\ClearFinishedQuestsService;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRepository;

final class ClearFinishedQuestsServiceTest extends TestCase
{
    public function testItClearsFinishedQuests(): void
    {
        $repository = $this->createMock(QuestRepository::class);

        $repository
            ->expects(self::once())
            ->method('clearCompletedAndDropped')
            ->with('player-1')
            ->willReturn(3);

        $service = new ClearFinishedQuestsService($repository);

        $result = $service->execute('player-1');

        self::assertSame(3, $result);
    }

    public function testItRejectsEmptyPlayerId(): void
    {
        $repository = $this->createMock(QuestRepository::class);

        $repository
            ->expects(self::never())
            ->method('clearCompletedAndDropped');

        $service = new ClearFinishedQuestsService($repository);

        $this->expectException(InvalidArgumentException::class);

        $service->execute(' ');
    }
}
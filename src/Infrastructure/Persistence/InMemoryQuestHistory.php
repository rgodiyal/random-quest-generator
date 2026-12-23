<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Infrastructure\Persistence;

use Rahul\RandomQuestGenerator\Domain\Quest\QuestHistory;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;

final class InMemoryQuestHistory implements QuestHistory
{
    /**
     * @var array<string, array<string, true>>
     */
    private array $history = [];

    public function hasReceived(
        string $playerId,
        QuestSignature $signature
    ): bool {
        return isset(
            $this->history[$playerId][$signature->getHash()]
        );
    }

    public function record(
        string $playerId,
        QuestSignature $signature
    ): void {
        $this->history[$playerId][$signature->getHash()] = true;
    }
}

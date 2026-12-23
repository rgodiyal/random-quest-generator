<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

interface QuestHistory
{
    public function hasReceived(
        string $playerId,
        QuestSignature $signature
    ): bool;

    public function record(
        string $playerId,
        QuestSignature $signature
    ): void;
}

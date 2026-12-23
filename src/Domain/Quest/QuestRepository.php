<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

interface QuestRepository
{
    public function save(string $playerId, Quest $quest): void;

    /**
     * @return list<Quest>
     */
    public function findByPlayerId(string $playerId): array;

    public function findBySignature(
        string $playerId,
        QuestSignature $signature
    ): ?Quest;

    public function update(string $playerId, Quest $quest): void;

    public function clearCompletedAndDropped(string $playerId): int;
}
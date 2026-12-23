<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Application\Quest;

use Rahul\RandomQuestGenerator\Domain\Quest\QuestRepository;

final readonly class ClearFinishedQuestsService
{
    public function __construct(
        private QuestRepository $repository
    ) {}

    public function execute(string $playerId): int
    {
        if (trim($playerId) === '') {
            throw new \InvalidArgumentException(
                'Player ID cannot be empty.'
            );
        }

        return $this->repository->clearCompletedAndDropped($playerId);
    }
}
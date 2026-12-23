<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Application\Quest;

use DomainException;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRepository;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;

final readonly class CompleteQuestService
{
    public function __construct(
        private QuestRepository $repository
    ) {}

    public function execute(
        string $playerId,
        QuestSignature $signature
    ): void {
        $quest = $this->repository->findBySignature(
            $playerId,
            $signature
        );

        if ($quest === null) {
            throw new DomainException('Quest not found.');
        }

        $quest->complete();

        $this->repository->update($playerId, $quest);
    }
}
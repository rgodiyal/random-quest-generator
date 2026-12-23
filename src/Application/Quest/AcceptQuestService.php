<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Application\Quest;

use DomainException;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestListPolicy;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRepository;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestStatus;

final readonly class AcceptQuestService
{
    public function __construct(
        private QuestRepository $repository,
        private QuestListPolicy $questListPolicy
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

        $existingQuests = $this->repository->findByPlayerId($playerId);

        $activeQuestCount = count(array_filter(
            $existingQuests,
            fn ($existingQuest) => $existingQuest->getStatus() === QuestStatus::Active
        ));

        $this->questListPolicy->assertCanAcceptQuest($activeQuestCount);

        $quest->accept();

        $this->repository->update($playerId, $quest);
    }
}
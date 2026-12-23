<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Application\Quest;

use Rahul\RandomQuestGenerator\Application\Contracts\TransactionManager;
use Rahul\RandomQuestGenerator\Domain\Player\Player;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestGenerator;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestHistory;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestListPolicy;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRepository;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Throwable;

final readonly class GenerateQuestService
{
    public function __construct(
        private TransactionManager $transactionManager,
        private QuestGenerator $generator,
        private QuestRepository $repository,
        private QuestHistory $history,
        private QuestListPolicy $questListPolicy
    ) {}

    public function execute(string $playerId, Player $player): Quest
    {
        $this->transactionManager->begin();

        try {
            $existingQuests = $this->repository->findByPlayerId($playerId);

            $this->questListPolicy->assertCanAddQuest(
                count($existingQuests)
            );

            $quest = $this->generator->generate($playerId, $player);

            $signature = new QuestSignature($quest);

            $this->repository->save($playerId, $quest);

            $this->history->record($playerId, $signature);

            $this->transactionManager->commit();

            return $quest;
        } catch (Throwable $exception) {
            if ($this->transactionManager->isActive()) {
                $this->transactionManager->rollBack();
            }

            throw $exception;
        }
    }
}

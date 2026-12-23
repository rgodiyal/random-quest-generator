<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

use DomainException;
use InvalidArgumentException;
use Rahul\RandomQuestGenerator\Domain\Player\Player;

final readonly class QuestGenerator
{
    public function __construct(
        private QuestCombinationBuilder $builder,
        private QuestCombinationSelector $selector,
        private QuestFactory $factory,
        private QuestHistory $history
    ) {}

    public function generate(string $playerId, Player $player): Quest
    {
        if (trim($playerId) === '') {
            throw new InvalidArgumentException(
                'Player ID cannot be empty.'
            );
        }

        $combinations = $this->builder->build($player);

        if ($combinations === []) {
            throw new DomainException(
                'No eligible quest combinations found for this player.'
            );
        }

        $availableQuests = [];

        foreach ($combinations as $combination) {
            $quests = $this->factory->createAll($combination);

            foreach ($quests as $quest) {
                $signature = new QuestSignature($quest);

                if ($this->history->hasReceived($playerId, $signature)) {
                    continue;
                }

                $availableQuests[] = $quest;
            }
        }

        if ($availableQuests === []) {
            throw new DomainException(
                'No new quests are available for this player.'
            );
        }

        $index = $this->selector->selectIndex(
            count($availableQuests)
        );

        return $availableQuests[$index];
    }
}

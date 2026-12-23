<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

use Rahul\RandomQuestGenerator\Domain\Random\RandomNumberGenerator;

final readonly class QuestFactory
{
    public function __construct(
        private QuestComponentCatalog $catalog,
        private RandomNumberGenerator $random
    ) {
    }

    public function create(array $combination): Quest
    {
        $target = $combination['target'];

        $quantityRange = $this->catalog->getQuantityRange($target);

        $rewardConfig = $this->catalog->getRewardConfig($target);

        $quantity = $this->random->getInt(
            $quantityRange['min'],
            $quantityRange['max']
        );

        $rewardAmount = $this->random->getInt(
            $rewardConfig['amount_range']['min'],
            $rewardConfig['amount_range']['max']
        );

        $reward = new Reward(
            $rewardConfig['type'],
            $rewardAmount
        );

        $requirements = $this->catalog->getTargetRequirements($target);

        return new Quest(
            action: $combination['action'],
            target: $target,
            quantity: $quantity,
            location: $combination['location'],
            destination: $combination['destination'],
            reward: $reward,
            requirements: $requirements
        );
    }

    /**
     * @param array{
     *     action: string,
     *     target: string,
     *     location: string,
     *     destination: string
     * } $combination
     *
     * @return list<Quest>
     */
    public function createAll(array $combination): array
    {
        $target = $combination['target'];

        $quantityRange = $this->catalog->getQuantityRange($target);
        $rewardConfig = $this->catalog->getRewardConfig($target);

        $requirements = $this->catalog->getTargetRequirements($target);

        $quests = [];

        for (
            $quantity = $quantityRange['min'];
            $quantity <= $quantityRange['max'];
            $quantity++
        ) {
            for (
                $rewardAmount = $rewardConfig['amount_range']['min'];
                $rewardAmount <= $rewardConfig['amount_range']['max'];
                $rewardAmount++
            ) {
                $quests[] = new Quest(
                    action: $combination['action'],
                    target: $target,
                    quantity: $quantity,
                    location: $combination['location'],
                    destination: $combination['destination'],
                    reward: new Reward(
                        $rewardConfig['type'],
                        $rewardAmount
                    ),
                    requirements: $requirements
                );
            }
        }

        return $quests;
    }
}

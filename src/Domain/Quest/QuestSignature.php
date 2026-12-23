<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

final readonly class QuestSignature
{
    private string $hash;

    public function __construct(Quest $quest)
    {
        $identity = [
            'action' => strtolower(trim($quest->getAction())),
            'target' => strtolower(trim($quest->getTarget())),
            'quantity' => $quest->getQuantity(),
            'location' => strtolower(trim($quest->getLocation())),
            'destination' => strtolower(trim($quest->getDestination())),
            'reward' => [
                'type' => strtolower(trim($quest->getReward()->getType())),
                'amount' => $quest->getReward()->getAmount(),
            ],
        ];

        $this->hash = hash('sha256', json_encode($identity, JSON_THROW_ON_ERROR));
    }

    public function getHash(): string
    {
        return $this->hash;
    }

    public function equals(self $other): bool
    {
        return $this->hash === $other->hash;
    }
}
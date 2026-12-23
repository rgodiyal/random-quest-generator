<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Domain\Quest;

use InvalidArgumentException;
use Rahul\RandomQuestGenerator\Domain\Player\Player;

final class Quest
{
    private QuestStatus $status;

    public function __construct(
        private string $action,
        private string $target,
        private int $quantity,
        private string $location,
        private string $destination,
        private Reward $reward,
        private QuestRequirements $requirements
    ) {
        if (trim($action) === '') {
            throw new InvalidArgumentException('Action cannot be empty.');
        }

        if (trim($target) === '') {
            throw new InvalidArgumentException('Target cannot be empty.');
        }

        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }

        if (trim($location) === '') {
            throw new InvalidArgumentException('Location cannot be empty.');
        }

        if (trim($destination) === '') {
            throw new InvalidArgumentException('Destination cannot be empty.');
        }

        $this->status = QuestStatus::New;
    }

    public function getAction(): string
    {
        return $this->action;
    }

    public function getTarget(): string
    {
        return $this->target;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getLocation(): string
    {
        return $this->location;
    }

    public function getDestination(): string
    {
        return $this->destination;
    }

    public function getReward(): Reward
    {
        return $this->reward;
    }

    public function getRequirements(): QuestRequirements
    {
        return $this->requirements;
    }

    public function isAvailableTo(Player $player): bool
    {
        return $this->requirements->isSatisfiedBy($player);
    }

    public function getStatus(): QuestStatus
    {
        return $this->status;
    }

    public function accept(): void
    {
        $this->ensureStatus(QuestStatus::New);

        $this->status = QuestStatus::Active;
    }

    public function complete(): void
    {
        $this->ensureStatus(QuestStatus::Active);

        $this->status = QuestStatus::Completed;
    }

    public function drop(): void
    {
        $this->ensureStatus(QuestStatus::Active);

        $this->status = QuestStatus::Dropped;
    }

    private function ensureStatus(QuestStatus $expectedStatus): void
    {
        if ($this->status !== $expectedStatus) {
            throw new \DomainException(
                sprintf(
                    'Cannot perform this operation when quest status is "%s".',
                    $this->status->value
                )
            );
        }
    }

    public static function reconstitute(
        string $action,
        string $target,
        int $quantity,
        string $location,
        string $destination,
        Reward $reward,
        QuestRequirements $requirements,
        QuestStatus $status
    ): self {
        $quest = new self(
            action: $action,
            target: $target,
            quantity: $quantity,
            location: $location,
            destination: $destination,
            reward: $reward,
            requirements: $requirements
        );

        // Restore the persisted lifecycle status.
        $quest->status = $status;

        return $quest;
    }
}
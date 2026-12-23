<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Infrastructure\Persistence;

use PDO;
use Rahul\RandomQuestGenerator\Domain\Quest\Quest;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestComponentCatalog;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestRepository;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestStatus;
use Rahul\RandomQuestGenerator\Domain\Quest\Reward;

final readonly class SqliteQuestRepository implements QuestRepository
{
    public function __construct(
        private PDO $pdo,
        private QuestComponentCatalog $catalog
    ) {}

    public function save(string $playerId, Quest $quest): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO player_quests (
                player_id,
                quest_signature,
                action,
                target,
                quantity,
                location,
                destination,
                reward_type,
                reward_amount,
                status
            ) VALUES (
                :player_id,
                :quest_signature,
                :action,
                :target,
                :quantity,
                :location,
                :destination,
                :reward_type,
                :reward_amount,
                :status
            )'
        );

        $statement->execute([
            'player_id' => $playerId,
            'quest_signature' => (new QuestSignature($quest))->getHash(),
            'action' => $quest->getAction(),
            'target' => $quest->getTarget(),
            'quantity' => $quest->getQuantity(),
            'location' => $quest->getLocation(),
            'destination' => $quest->getDestination(),
            'reward_type' => $quest->getReward()->getType(),
            'reward_amount' => $quest->getReward()->getAmount(),
            'status' => $quest->getStatus()->value,
        ]);
    }

    /**
     * @return list<Quest>
     */
    public function findByPlayerId(string $playerId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT action, target, quantity, location, destination, reward_type, reward_amount, status
            FROM player_quests
            WHERE player_id = :player_id
            ORDER BY id ASC'
        );

        $statement->execute([
            'player_id' => $playerId,
        ]);

        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);

        $quests = [];

        foreach ($rows as $row) {
            $quests[] = $this->hydrate($row);
        }

        return $quests;
    }

    public function update(string $playerId, Quest $quest): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE player_quests
            SET status = :status,
                updated_at = CURRENT_TIMESTAMP
            WHERE player_id = :player_id
            AND quest_signature = :quest_signature'
        );

        $statement->execute([
            'status' => $quest->getStatus()->value,
            'player_id' => $playerId,
            'quest_signature' => (new QuestSignature($quest))->getHash(),
        ]);

        if ($statement->rowCount() !== 1) {
            throw new \RuntimeException(
                'Failed to update quest: quest record was not found.'
            );
        }
    }

    public function findBySignature(
        string $playerId,
        QuestSignature $signature
    ): ?Quest {
        $statement = $this->pdo->prepare(
            'SELECT action, target, quantity, location, destination, reward_type, reward_amount, status
            FROM player_quests
            WHERE player_id = :player_id
            AND quest_signature = :quest_signature
            LIMIT 1'
        );

        $statement->execute([
            'player_id' => $playerId,
            'quest_signature' => $signature->getHash(),
        ]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function clearCompletedAndDropped(string $playerId): int
    {
        $statement = $this->pdo->prepare(
            "DELETE FROM player_quests
            WHERE player_id = :player_id
            AND status IN ('completed', 'dropped')"
        );

        $statement->execute([
            'player_id' => $playerId,
        ]);

        return $statement->rowCount();
    }

    /**
     * @param array{
     *     action: string,
     *     target: string,
     *     quantity: int|string,
     *     location: string,
     *     destination: string,
     *     reward_type: string,
     *     reward_amount: int|string,
     *     status: string
     * } $row
     */
    private function hydrate(array $row): Quest
    {
        return Quest::reconstitute(
            action: $row['action'],
            target: $row['target'],
            quantity: (int) $row['quantity'],
            location: $row['location'],
            destination: $row['destination'],
            reward: new Reward(
                $row['reward_type'],
                (int) $row['reward_amount']
            ),
            requirements: $this->catalog->getTargetRequirements(
                $row['target']
            ),
            status: QuestStatus::from($row['status'])
        );
    }
}

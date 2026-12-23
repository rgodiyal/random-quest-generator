<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Infrastructure\Persistence;

use PDO;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestHistory;
use Rahul\RandomQuestGenerator\Domain\Quest\QuestSignature;

final readonly class SqliteQuestHistory implements QuestHistory
{
    public function __construct(
        private PDO $pdo
    ) {
    }

    public function hasReceived(
        string $playerId,
        QuestSignature $signature
    ): bool {
        $statement = $this->pdo->prepare(
            'SELECT 1
             FROM quest_history
             WHERE player_id = :player_id
             AND quest_signature = :quest_signature
             LIMIT 1'
        );

        $statement->execute([
            'player_id' => $playerId,
            'quest_signature' => $signature->getHash(),
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function record(
        string $playerId,
        QuestSignature $signature
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO quest_history (player_id, quest_signature)
             VALUES (:player_id, :quest_signature)'
        );

        $statement->execute([
            'player_id' => $playerId,
            'quest_signature' => $signature->getHash(),
        ]);
    }
}

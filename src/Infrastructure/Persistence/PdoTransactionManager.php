<?php

declare(strict_types=1);

namespace Rahul\RandomQuestGenerator\Infrastructure\Persistence;

use PDO;
use Rahul\RandomQuestGenerator\Application\Contracts\TransactionManager;

final readonly class PdoTransactionManager implements TransactionManager
{
    public function __construct(private PDO $pdo) {}

    public function begin(): void
    {
        $this->pdo->beginTransaction();
    }

    public function commit(): void
    {
        $this->pdo->commit();
    }

    public function rollback(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function isActive(): bool
    {
        return $this->pdo->inTransaction();
    }
}
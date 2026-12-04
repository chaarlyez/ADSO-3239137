<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\TransactionManager;
use Illuminate\Support\Facades\DB;

/**
 * Adapter of the {@see TransactionManager} port: it wraps the operation in a database transaction
 * (architecture §5). If the operation throws, the transaction rolls back and nothing is left
 * half-done: this way the loan decrements its units and creates its lines atomically (CA-06.3).
 */
final class EloquentTransactionManager implements TransactionManager
{
    public function run(callable $operation): mixed
    {
        return DB::transaction($operation);
    }
}

<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\TransactionManager;
use Illuminate\Support\Facades\DB;

/**
 * Adaptador del puerto {@see TransactionManager}: envuelve la operación en una transacción de la base
 * (architecture §5). Si la operación lanza, la transacción revierte y no queda nada a medias: así el
 * préstamo descuenta sus unidades y crea sus líneas de forma atómica (CA-06.3).
 */
final class EloquentTransactionManager implements TransactionManager
{
    public function run(callable $operation): mixed
    {
        return DB::transaction($operation);
    }
}

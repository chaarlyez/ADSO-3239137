<?php

declare(strict_types=1);

namespace App\Application\Port;

/**
 * Transactional boundary port (architecture §5). A loan decrements units and creates the header
 * with its lines in **a single** transaction: if anything throws, nothing is recorded (CA-06.3).
 * The real adapter wraps `DB::transaction`; the test fake runs the operation as is.
 *
 * @template T
 */
interface TransactionManager
{
    /**
     * Runs the operation inside a transaction and returns its result; rolls back if it throws.
     *
     * @param callable(): T $operation
     * @return T
     */
    public function run(callable $operation): mixed;
}

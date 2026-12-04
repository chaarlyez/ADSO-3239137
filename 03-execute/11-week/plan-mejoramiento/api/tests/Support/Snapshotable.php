<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * A double that knows how to snapshot and restore its state, so that {@see SnapshotTransactionManager}
 * simulates the "all or nothing" of a transaction (CA-06.3): if the operation throws, the state
 * returns to the previous one and nothing is left half-done.
 */
interface Snapshotable
{
    public function snapshot(): mixed;

    public function restore(mixed $snapshot): void;
}

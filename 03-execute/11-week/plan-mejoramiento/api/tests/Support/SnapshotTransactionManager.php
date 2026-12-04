<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\TransactionManager;

/**
 * Double of the transactional port. It snapshots the given doubles before running; if the operation
 * throws, it restores them and rethrows. This way a test without a database verifies the real
 * atomicity of the loan (CA-06.3): if the second line runs out of units, the first is not left
 * decremented.
 */
final class SnapshotTransactionManager implements TransactionManager
{
    /** @var list<Snapshotable> */
    private array $participants;

    public function __construct(Snapshotable ...$participants)
    {
        $this->participants = array_values($participants);
    }

    public function run(callable $operation): mixed
    {
        $snapshots = array_map(static fn (Snapshotable $p) => $p->snapshot(), $this->participants);

        try {
            return $operation();
        } catch (\Throwable $e) {
            foreach ($this->participants as $i => $participant) {
                $participant->restore($snapshots[$i]);
            }
            throw $e;
        }
    }
}

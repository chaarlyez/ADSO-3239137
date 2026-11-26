<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\TransactionManager;

/**
 * Doble del puerto transaccional. Fotografía los dobles indicados antes de correr; si la operación
 * lanza, los restaura y relanza. Así una prueba sin base verifica la atomicidad real del préstamo
 * (CA-06.3): si la segunda línea se queda sin unidades, la primera no queda descontada.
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

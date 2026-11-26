<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Un doble que sabe fotografiar y restaurar su estado, para que {@see SnapshotTransactionManager}
 * simule el «todo o nada» de una transacción (CA-06.3): si la operación lanza, el estado vuelve al
 * de antes y no queda nada a medias.
 */
interface Snapshotable
{
    public function snapshot(): mixed;

    public function restore(mixed $snapshot): void;
}

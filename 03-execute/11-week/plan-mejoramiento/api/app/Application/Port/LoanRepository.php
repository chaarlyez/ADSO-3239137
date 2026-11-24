<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;

/**
 * Puerto de persistencia de préstamos (architecture §2). Guarda la cabecera y sus líneas juntas y
 * ofrece las consultas que las reglas que cruzan agregados necesitan (CA-06.4, CA-06.5). La
 * transacción del alta la coordina `TransactionManager`; aquí solo se escribe y se lee.
 */
interface LoanRepository
{
    /** Guarda el préstamo con sus líneas (congeladas y con `due_at`) y lo devuelve con ids. */
    public function save(Loan $loan): Loan;

    /** El préstamo con sus líneas, o `null` si no existe (HU-08). */
    public function findById(int $id): ?Loan;

    /** La línea con ese id, o `null` si no existe (para la devolución, HU-07). */
    public function findLineById(int $id): ?LoanLine;

    /**
     * Marca la devolución de forma atómica: `true` si la línea estaba sin devolver y se marcó,
     * `false` si ya estaba devuelta (CA-07.2). Nunca suma unidad dos veces.
     */
    public function markLineReturned(int $lineId, \DateTimeImmutable $at): bool;

    /** Cuántos equipos tiene el docente sin devolver, para el tope de 2 (CA-06.4). */
    public function countOpenLinesForTeacher(int $teacherId): int;

    /** Si el docente tiene alguna línea vencida sin devolver respecto de `now` (CA-06.5). */
    public function hasOverdueLinesForTeacher(int $teacherId, \DateTimeImmutable $now): bool;

    /** Si el equipo tiene líneas abiertas; impide su baja lógica (CA-03.5). */
    public function equipmentHasOpenLines(int $equipmentId): bool;
}

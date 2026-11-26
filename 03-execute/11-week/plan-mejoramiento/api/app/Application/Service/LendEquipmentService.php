<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\ConflictException;
use App\Application\Exception\NotFoundException;
use App\Application\Exception\ValidationException;
use App\Application\Port\CategoryRepository;
use App\Application\Port\Clock;
use App\Application\Port\EquipmentRepository;
use App\Application\Port\LoanRepository;
use App\Application\Port\TeacherRepository;
use App\Application\Port\TransactionManager;
use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;

/**
 * Registra un préstamo (HU-06): el caso crítico del sistema. Coordina las reglas que cruzan
 * agregados —máximo 2 equipos sin devolver por docente (CA-06.4) y «sin vencidos para pedir»
 * (CA-06.5)— que la raíz {@see Loan} no puede ver por sí sola.
 *
 * Es **atómico** (CA-06.3): el descuento de cada unidad y el alta de la cabecera con sus líneas
 * ocurren dentro de una sola transacción; si una línea se queda sin unidades, la transacción revierte
 * y **no se registra nada**. El descuento usa el UPDATE condicional del repositorio, donde descansa
 * la concurrencia de la última unidad (RNF-2, ADR-002). Cada línea congela nombre, referencia y
 * nombre de categoría del instante del préstamo (CA-06.6, RN-4).
 */
final readonly class LendEquipmentService
{
    private const MAX_OPEN_PER_TEACHER = 2;

    public function __construct(
        private EquipmentRepository $equipment,
        private LoanRepository $loans,
        private TeacherRepository $teachers,
        private CategoryRepository $categories,
        private Clock $clock,
        private TransactionManager $tx,
    ) {
    }

    /**
     * @param list<int> $equipmentIds de 1 a 2 equipos distintos
     */
    public function handle(int $teacherId, int $createdBy, array $equipmentIds): Loan
    {
        if ($this->teachers->findById($teacherId) === null) {
            throw new NotFoundException('El docente no existe.');
        }

        $count = count($equipmentIds);
        if ($count < 1 || $count > self::MAX_OPEN_PER_TEACHER) {
            throw new ValidationException('Un préstamo debe tener 1 o 2 líneas.');
        }
        if (count(array_unique($equipmentIds)) !== $count) {
            throw new ValidationException('No se puede repetir el mismo equipo en un préstamo.');
        }

        $now = $this->clock->now();

        // CA-06.5: un docente con vencidos no pide otro hasta devolverlos (409).
        if ($this->loans->hasOverdueLinesForTeacher($teacherId, $now)) {
            throw new ConflictException('El docente tiene equipos vencidos; debe devolverlos antes de pedir otro.');
        }

        // CA-06.4: el total sin devolver (lo ya abierto más lo que se pide) no puede pasar de 2 (422).
        $open = $this->loans->countOpenLinesForTeacher($teacherId);
        if ($open + $count > self::MAX_OPEN_PER_TEACHER) {
            throw new ValidationException(
                "Un docente no puede tener más de 2 equipos sin devolver (actualmente tiene {$open})."
            );
        }

        return $this->tx->run(function () use ($teacherId, $createdBy, $equipmentIds, $now): Loan {
            $lines = [];
            foreach ($equipmentIds as $equipmentId) {
                $equipment = $this->equipment->findActiveById($equipmentId);
                if ($equipment === null) {
                    throw new NotFoundException("El equipo {$equipmentId} no existe o fue dado de baja.");
                }

                // Descuento atómico: si otro ganó la última unidad, revierte todo lo ya descontado.
                if (!$this->equipment->decrementAvailable($equipmentId)) {
                    throw new ConflictException("No hay unidades disponibles del equipo «{$equipment->name()}».");
                }

                $category = $this->categories->findById($equipment->categoryId());
                if ($category === null) {
                    throw new NotFoundException('La categoría del equipo no existe.');
                }

                $lines[] = LoanLine::forLoan(
                    (int) $equipment->id(),
                    $equipment->name(),
                    (string) $equipment->reference(),
                    $category->name(),
                    $now,
                );
            }

            $loan = new Loan(null, $teacherId, $createdBy, $now, $lines);

            return $this->loans->save($loan);
        });
    }
}

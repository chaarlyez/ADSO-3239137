<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Support;

use App\Application\Query\Paginated;
use App\Application\Report\MostRequestedRow;
use App\Application\Report\OverdueRow;
use App\Domain\Catalog\Equipment;
use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;
use App\Domain\Teacher\Teacher;
use App\Domain\User\User;

/**
 * Convierte entidades y resultados del dominio/aplicación en los cuerpos JSON del contrato. Fechas en
 * ISO-8601 UTC (RN-6). Nunca expone `password_hash` (RNF-3). El `status` del préstamo y los días de
 * retraso se **calculan** con el instante dado (Art. VII); no se leen de ninguna columna.
 */
final class Presenter
{
    public static function iso(\DateTimeInterface $at): string
    {
        return \DateTimeImmutable::createFromInterface($at)
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:s\Z');
    }

    /** @return array<string, mixed> */
    public static function user(User $user): array
    {
        return [
            'id' => $user->id(),
            'username' => $user->username(),
            'role' => $user->role()->value,
        ];
    }

    /** @return array<string, mixed> */
    public static function equipment(Equipment $equipment): array
    {
        return [
            'id' => $equipment->id(),
            'name' => $equipment->name(),
            'reference' => (string) $equipment->reference(),
            'categoryId' => $equipment->categoryId(),
            'totalUnits' => $equipment->totalUnits(),
            'availableUnits' => $equipment->availableUnits(),
            'photoKey' => $equipment->photoKey(),
            'active' => $equipment->isActive(),
        ];
    }

    /** @return array<string, mixed> */
    public static function teacher(Teacher $teacher): array
    {
        return [
            'id' => $teacher->id(),
            'name' => $teacher->name(),
            'document' => $teacher->document(),
        ];
    }

    /** @return array<string, mixed> */
    public static function line(LoanLine $line, \DateTimeImmutable $now): array
    {
        return [
            'id' => $line->id(),
            'equipmentId' => $line->equipmentId(),
            'equipmentName' => $line->equipmentName(),
            'equipmentReference' => $line->equipmentReference(),
            'categoryName' => $line->categoryName(),
            'dueAt' => self::iso($line->dueAt()),
            'returnedAt' => $line->returnedAt() === null ? null : self::iso($line->returnedAt()),
            'status' => $line->status($now)->value,
        ];
    }

    /** @return array<string, mixed> */
    public static function loan(Loan $loan, \DateTimeImmutable $now): array
    {
        $lines = array_map(fn (LoanLine $l): array => self::line($l, $now), $loan->lines());

        return [
            'id' => $loan->id(),
            'teacherId' => $loan->teacherId(),
            'createdBy' => $loan->createdBy(),
            'loanedAt' => self::iso($loan->loanedAt()),
            'dueAt' => $lines[0]['dueAt'] ?? null,
            'status' => $loan->status($now)->value,
            'lines' => $lines,
        ];
    }

    /** @return array<string, mixed> */
    public static function overdueRow(OverdueRow $row): array
    {
        return [
            'lineId' => $row->lineId,
            'equipmentId' => $row->equipmentId,
            'equipmentName' => $row->equipmentName,
            'equipmentReference' => $row->equipmentReference,
            'teacherName' => $row->teacherName,
            'teacherDocument' => $row->teacherDocument,
            'dueAt' => self::iso($row->dueAt),
            'daysLate' => $row->daysLate,
        ];
    }

    /** @return array<string, mixed> */
    public static function mostRequestedRow(MostRequestedRow $row): array
    {
        return [
            'equipmentId' => $row->equipmentId,
            'equipmentName' => $row->equipmentName,
            'equipmentReference' => $row->equipmentReference,
            'categoryName' => $row->categoryName,
            'times' => $row->times,
        ];
    }

    /**
     * Respuesta paginada envolvente del contrato (§3): `{ data, page, size, total }`.
     *
     * @param Paginated<object> $paginated
     * @param callable(mixed): array<string, mixed> $map
     * @return array<string, mixed>
     */
    public static function page(Paginated $paginated, callable $map): array
    {
        return [
            'data' => array_map($map, $paginated->items),
            'page' => $paginated->page,
            'size' => $paginated->size,
            'total' => $paginated->total,
        ];
    }
}

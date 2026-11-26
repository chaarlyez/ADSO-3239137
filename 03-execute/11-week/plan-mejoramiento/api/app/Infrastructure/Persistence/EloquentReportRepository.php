<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\ReportRepository;
use App\Application\Report\MostRequestedRow;
use App\Application\Report\OverdueRow;
use Illuminate\Support\Facades\DB;

/**
 * Adaptador del puerto {@see ReportRepository}. Los dos reportes son consultas agregadas que leen de
 * las líneas de préstamo **congeladas** (RN-4, Art. VIII): por eso un periodo cerrado no cambia aunque
 * luego se renombre el equipo o su categoría (CA-10.4, ADR-004). El `GROUP BY` y el orden van en SQL.
 */
final class EloquentReportRepository implements ReportRepository
{
    public function mostRequested(\DateTimeImmutable $from, \DateTimeImmutable $to): array
    {
        return DB::table('loan_lines as ll')
            ->join('loans as l', 'l.id', '=', 'll.loan_id')
            ->whereBetween('l.loaned_at', [$from, $to])
            ->groupBy('ll.equipment_id', 'll.equipment_name', 'll.equipment_reference', 'll.category_name')
            ->orderByDesc('times')
            ->orderBy('ll.equipment_name')
            ->select(
                'll.equipment_id',
                'll.equipment_name',
                'll.equipment_reference',
                'll.category_name',
                DB::raw('count(*) as times'),
            )
            ->get()
            ->map(fn (object $r): MostRequestedRow => new MostRequestedRow(
                (int) $r->equipment_id,
                $r->equipment_name,
                $r->equipment_reference,
                $r->category_name,
                (int) $r->times,
            ))
            ->all();
    }

    public function overdue(\DateTimeImmutable $now): array
    {
        return DB::table('loan_lines as ll')
            ->join('loans as l', 'l.id', '=', 'll.loan_id')
            ->join('teachers as t', 't.id', '=', 'l.teacher_id')
            ->whereNull('ll.returned_at')
            ->where('ll.due_at', '<', $now)
            ->orderBy('ll.due_at') // vencimiento más antiguo primero = más días de retraso primero (CA-09.2)
            ->select(
                'll.id',
                'll.equipment_id',
                'll.equipment_name',
                'll.equipment_reference',
                't.name as teacher_name',
                't.document as teacher_document',
                'll.due_at',
            )
            ->get()
            ->map(function (object $r) use ($now): OverdueRow {
                $dueAt = new \DateTimeImmutable((string) $r->due_at);
                $daysLate = intdiv($now->getTimestamp() - $dueAt->getTimestamp(), 86400);

                return new OverdueRow(
                    (int) $r->id,
                    (int) $r->equipment_id,
                    $r->equipment_name,
                    $r->equipment_reference,
                    $r->teacher_name,
                    $r->teacher_document,
                    $dueAt,
                    $daysLate,
                );
            })
            ->all();
    }
}

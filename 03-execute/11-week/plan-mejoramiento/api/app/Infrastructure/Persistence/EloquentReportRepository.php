<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\ReportRepository;
use App\Application\Report\MostRequestedRow;
use App\Application\Report\OverdueRow;
use Illuminate\Support\Facades\DB;

/**
 * Adapter of the {@see ReportRepository} port. Both reports are aggregate queries that read from the
 * **frozen** loan lines (RN-4, Art. VIII): that is why a closed period does not change even if the
 * equipment or its category is later renamed (CA-10.4, ADR-004). The `GROUP BY` and the ordering go
 * in SQL.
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
            ->orderBy('ll.due_at') // oldest due date first = most days late first (CA-09.2)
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

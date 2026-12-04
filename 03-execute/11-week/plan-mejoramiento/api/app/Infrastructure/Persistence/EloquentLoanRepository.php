<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\LoanRepository;
use App\Domain\Loan\Loan;
use App\Domain\Loan\LoanLine;
use App\Infrastructure\Persistence\Eloquent\LoanLineModel;
use App\Infrastructure\Persistence\Eloquent\LoanModel;

/**
 * Eloquent adapter of the {@see LoanRepository} port. It stores the header and its lines together
 * (atomicity is provided by the {@see EloquentTransactionManager} that wraps the operation). The
 * return mark is an atomic conditional UPDATE: an already-returned line is not marked again
 * (CA-07.2).
 */
final class EloquentLoanRepository implements LoanRepository
{
    public function save(Loan $loan): Loan
    {
        $model = new LoanModel();
        $model->teacher_id = $loan->teacherId();
        $model->created_by = $loan->createdBy();
        $model->loaned_at = $loan->loanedAt();
        $model->save();

        foreach ($loan->lines() as $line) {
            $lineModel = new LoanLineModel();
            $lineModel->loan_id = $model->id;
            $lineModel->equipment_id = $line->equipmentId();
            $lineModel->equipment_name = $line->equipmentName();
            $lineModel->equipment_reference = $line->equipmentReference();
            $lineModel->category_name = $line->categoryName();
            $lineModel->due_at = $line->dueAt();
            $lineModel->returned_at = $line->returnedAt();
            $lineModel->save();
        }

        return $this->findById((int) $model->id);
    }

    public function findById(int $id): ?Loan
    {
        $model = LoanModel::query()->with('lines')->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function findLineById(int $id): ?LoanLine
    {
        $model = LoanLineModel::query()->find($id);

        return $model === null ? null : $this->lineToDomain($model);
    }

    public function markLineReturned(int $lineId, \DateTimeImmutable $at): bool
    {
        $affected = LoanLineModel::query()
            ->whereKey($lineId)
            ->whereNull('returned_at')
            ->update(['returned_at' => $at]);

        return $affected === 1;
    }

    public function countOpenLinesForTeacher(int $teacherId): int
    {
        return LoanLineModel::query()
            ->whereNull('returned_at')
            ->whereIn('loan_id', LoanModel::query()->where('teacher_id', $teacherId)->select('id'))
            ->count();
    }

    public function hasOverdueLinesForTeacher(int $teacherId, \DateTimeImmutable $now): bool
    {
        return LoanLineModel::query()
            ->whereNull('returned_at')
            ->where('due_at', '<', $now)
            ->whereIn('loan_id', LoanModel::query()->where('teacher_id', $teacherId)->select('id'))
            ->exists();
    }

    public function equipmentHasOpenLines(int $equipmentId): bool
    {
        return LoanLineModel::query()
            ->where('equipment_id', $equipmentId)
            ->whereNull('returned_at')
            ->exists();
    }

    private function toDomain(LoanModel $model): Loan
    {
        $lines = $model->lines
            ->sortBy('id')
            ->map(fn (LoanLineModel $m): LoanLine => $this->lineToDomain($m))
            ->values()
            ->all();

        return new Loan(
            (int) $model->id,
            (int) $model->teacher_id,
            (int) $model->created_by,
            \DateTimeImmutable::createFromInterface($model->loaned_at),
            $lines,
        );
    }

    private function lineToDomain(LoanLineModel $model): LoanLine
    {
        return new LoanLine(
            (int) $model->id,
            (int) $model->equipment_id,
            $model->equipment_name,
            $model->equipment_reference,
            $model->category_name,
            \DateTimeImmutable::createFromInterface($model->due_at),
            $model->returned_at === null ? null : \DateTimeImmutable::createFromInterface($model->returned_at),
        );
    }
}

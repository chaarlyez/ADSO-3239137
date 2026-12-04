<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Port\TeacherRepository;
use App\Application\Query\Paginated;
use App\Domain\Teacher\Teacher;
use App\Infrastructure\Persistence\Eloquent\TeacherModel;
use Illuminate\Contracts\Database\Query\Builder;

/**
 * Eloquent adapter of the {@see TeacherRepository} port. No delete method: the teacher is not
 * deleted (CA-05.3). The search is case-insensitive (PostgreSQL `ilike`) over name or document,
 * ordered by name and paginated (CA-05.2).
 */
final class EloquentTeacherRepository implements TeacherRepository
{
    public function save(Teacher $teacher): Teacher
    {
        $model = $teacher->id() !== null
            ? TeacherModel::query()->findOrFail($teacher->id())
            : new TeacherModel();

        $model->name = $teacher->name();
        $model->document = $teacher->document();
        $model->save();

        return $this->toDomain($model);
    }

    public function findById(int $id): ?Teacher
    {
        $model = TeacherModel::query()->find($id);

        return $model === null ? null : $this->toDomain($model);
    }

    public function findByDocument(string $document): ?Teacher
    {
        $model = TeacherModel::query()->where('document', trim($document))->first();

        return $model === null ? null : $this->toDomain($model);
    }

    public function search(?string $text, int $page, int $size): Paginated
    {
        $query = TeacherModel::query();
        if ($text !== null && $text !== '') {
            $like = '%' . $text . '%';
            $query->where(function (Builder $q) use ($like): void {
                $q->where('name', 'ilike', $like)->orWhere('document', 'ilike', $like);
            });
        }

        $total = (clone $query)->count();
        $items = $query->orderBy('name')
            ->forPage($page, $size)
            ->get()
            ->map(fn (TeacherModel $m): Teacher => $this->toDomain($m))
            ->all();

        return new Paginated($items, $total, $page, $size);
    }

    private function toDomain(TeacherModel $model): Teacher
    {
        return new Teacher((int) $model->id, $model->name, $model->document);
    }
}

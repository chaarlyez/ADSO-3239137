<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\TeacherRepository;
use App\Application\Query\Paginated;
use App\Domain\Teacher\Teacher;

/**
 * Repositorio de docentes en memoria. Sin método de borrado a propósito: el docente no se elimina
 * (CA-05.3, RN-5). La unicidad del documento la verifica el servicio antes de guardar (CA-05.1).
 */
final class InMemoryTeacherRepository implements TeacherRepository
{
    /** @var array<int, Teacher> */
    private array $teachers = [];
    private int $nextId = 1;

    public function save(Teacher $teacher): Teacher
    {
        $id = $teacher->id() ?? $this->nextId++;
        $stored = new Teacher($id, $teacher->name(), $teacher->document());
        $this->teachers[$id] = $stored;

        return $stored;
    }

    public function findById(int $id): ?Teacher
    {
        return $this->teachers[$id] ?? null;
    }

    public function findByDocument(string $document): ?Teacher
    {
        $document = trim($document);
        foreach ($this->teachers as $teacher) {
            if ($teacher->document() === $document) {
                return $teacher;
            }
        }

        return null;
    }

    public function search(?string $text, int $page, int $size): Paginated
    {
        $matches = array_values(array_filter(
            $this->teachers,
            static function (Teacher $t) use ($text): bool {
                if ($text === null || $text === '') {
                    return true;
                }
                $needle = mb_strtolower($text);

                return str_contains(mb_strtolower($t->name()), $needle)
                    || str_contains(mb_strtolower($t->document()), $needle);
            }
        ));

        usort($matches, static fn (Teacher $a, Teacher $b) => $a->name() <=> $b->name());
        $slice = array_slice($matches, ($page - 1) * $size, $size);

        return new Paginated($slice, count($matches), $page, $size);
    }
}

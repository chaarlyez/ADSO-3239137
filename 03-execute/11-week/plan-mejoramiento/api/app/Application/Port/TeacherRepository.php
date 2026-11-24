<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Query\Paginated;
use App\Domain\Teacher\Teacher;

/**
 * Puerto de persistencia de docentes (architecture §2). El docente no se elimina (CA-05.3, RN-5):
 * no hay método de borrado. El documento es único; esa unicidad la impone la base (data-model §9).
 */
interface TeacherRepository
{
    /** Crea o actualiza el docente y lo devuelve con su id. */
    public function save(Teacher $teacher): Teacher;

    /** El docente con ese id, o `null` si no existe. */
    public function findById(int $id): ?Teacher;

    /** El docente con ese documento, o `null`; sirve para detectar el repetido (CA-05.1). */
    public function findByDocument(string $document): ?Teacher;

    /**
     * Búsqueda paginada por nombre o documento (CA-05.2).
     *
     * @return Paginated<Teacher>
     */
    public function search(?string $text, int $page, int $size): Paginated;
}

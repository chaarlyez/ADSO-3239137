<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Query\Paginated;
use App\Domain\Teacher\Teacher;

/**
 * Persistence port for teachers (architecture §2). A teacher is not deleted (CA-05.3, RN-5): there
 * is no delete method. The document is unique; that uniqueness is enforced by the database
 * (data-model §9).
 */
interface TeacherRepository
{
    /** Creates or updates the teacher and returns it with its id. */
    public function save(Teacher $teacher): Teacher;

    /** The teacher with that id, or `null` if it does not exist. */
    public function findById(int $id): ?Teacher;

    /** The teacher with that document, or `null`; used to detect the duplicate (CA-05.1). */
    public function findByDocument(string $document): ?Teacher;

    /**
     * Paginated search by name or document (CA-05.2).
     *
     * @return Paginated<Teacher>
     */
    public function search(?string $text, int $page, int $size): Paginated;
}

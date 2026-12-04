<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\ConflictException;
use App\Application\Port\TeacherRepository;
use App\Domain\Teacher\Teacher;

/**
 * Registers a teacher (HU-05). Created by admin or assistant. The document is unique: if repeated,
 * 409 (CA-05.1). The teacher is data, not a user, and is **not deleted** (CA-05.3, RN-5): that is
 * why this service only creates.
 */
final readonly class CreateTeacherService
{
    public function __construct(private TeacherRepository $teachers)
    {
    }

    public function handle(string $name, string $document): Teacher
    {
        $document = trim($document);
        if ($this->teachers->findByDocument($document) !== null) {
            throw new ConflictException('Ya existe un docente con ese documento.');
        }

        $teacher = new Teacher(null, $name, $document);

        return $this->teachers->save($teacher);
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\ConflictException;
use App\Application\Port\TeacherRepository;
use App\Domain\Teacher\Teacher;

/**
 * Da de alta un docente (HU-05). Lo crean admin o auxiliar. El documento es único: repetido, 409
 * (CA-05.1). El docente es un dato, no un usuario, y **no se elimina** (CA-05.3, RN-5): por eso este
 * servicio solo crea.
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

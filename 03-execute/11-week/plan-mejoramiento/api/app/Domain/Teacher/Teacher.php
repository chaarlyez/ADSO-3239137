<?php

declare(strict_types=1);

namespace App\Domain\Teacher;

use App\Domain\Shared\DomainException;

/**
 * Teacher (data-model §4). It is **data, not a user** (spec §1): it does not sign in and is **not
 * deleted** (CA-05.3, RN-5). The document is unique; that uniqueness is enforced by the database
 * (data-model §9).
 */
final class Teacher
{
    private string $name;
    private string $document;

    public function __construct(
        private ?int $id,
        string $name,
        string $document,
    ) {
        $name = trim($name);
        $document = trim($document);
        if ($name === '') {
            throw new DomainException('El nombre del docente es obligatorio.');
        }
        if ($document === '') {
            throw new DomainException('El documento del docente es obligatorio.');
        }

        $this->name = $name;
        $this->document = $document;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function document(): string
    {
        return $this->document;
    }
}

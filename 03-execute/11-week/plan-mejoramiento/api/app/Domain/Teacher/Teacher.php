<?php

declare(strict_types=1);

namespace App\Domain\Teacher;

use App\Domain\Shared\DomainException;

/**
 * Docente (data-model §4). Es un **dato, no un usuario** (spec §1): no inicia sesión y **no se
 * elimina** (CA-05.3, RN-5). El documento es único; esa unicidad la impone la base (data-model §9).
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

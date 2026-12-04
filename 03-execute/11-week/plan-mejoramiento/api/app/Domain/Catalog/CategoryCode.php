<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/**
 * The five fixed categories (data-model §2). The `value` is the stable English key that the
 * database stores; `displayName()` is the Spanish name that a loan line freezes (RN-4, Art. VIII,
 * XI). Closed catalog: the API neither creates nor deletes categories (out of scope).
 */
enum CategoryCode: string
{
    case Cameras = 'cameras';
    case Microphones = 'microphones';
    case Lights = 'lights';
    case Projectors = 'projectors';
    case Tripods = 'tripods';

    /** User-facing name, in Spanish (the one frozen onto the line). */
    public function displayName(): string
    {
        return match ($this) {
            self::Cameras => 'Cámaras',
            self::Microphones => 'Micrófonos',
            self::Lights => 'Luces',
            self::Projectors => 'Proyectores',
            self::Tripods => 'Trípodes',
        };
    }
}

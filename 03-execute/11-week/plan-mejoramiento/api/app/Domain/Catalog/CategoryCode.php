<?php

declare(strict_types=1);

namespace App\Domain\Catalog;

/**
 * Las cinco categorías fijas (data-model §2). El `value` es la clave estable en inglés que
 * guarda la base; `displayName()` es el nombre en español que una línea de préstamo congela
 * (RN-4, Art. VIII, XI). Catálogo cerrado: la API no crea ni borra categorías (fuera de alcance).
 */
enum CategoryCode: string
{
    case Cameras = 'cameras';
    case Microphones = 'microphones';
    case Lights = 'lights';
    case Projectors = 'projectors';
    case Tripods = 'tripods';

    /** Nombre para el usuario, en español (el que se congela en la línea). */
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

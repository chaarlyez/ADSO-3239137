<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * Rol de un usuario del sistema (spec §1). `admin` lo provisiona el despliegue desde variables de
 * entorno; **nadie lo otorga en ejecución** (CA-02.3). El docente no tiene rol: no es usuario.
 */
enum Role: string
{
    case Admin = 'admin';
    case Assistant = 'assistant';
}

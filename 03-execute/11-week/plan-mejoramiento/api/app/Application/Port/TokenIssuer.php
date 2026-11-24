<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Security\TokenClaims;
use App\Domain\User\Role;

/**
 * Puerto de emisión y validación del token de sesión (architecture §2). El rol viaja dentro del
 * token, no en el cuerpo de la petición (architecture §7). El adaptador real es JWT con vigencia
 * de 8 horas (CA-01.1, plan §1); la clave de firma viene del entorno (Art. IX).
 */
interface TokenIssuer
{
    /** Emite un token para el usuario con su rol, vigente 8 horas (CA-01.1). */
    public function issue(int $userId, Role $role): string;

    /** Las claims si el token es válido y no expiró; `null` en cualquier otro caso (CA-01.3). */
    public function validate(string $token): ?TokenClaims;
}

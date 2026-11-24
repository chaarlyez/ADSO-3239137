<?php

declare(strict_types=1);

namespace App\Application\Port;

/**
 * Puerto de hash de contraseñas (architecture §2). La aplicación ve claves en claro solo de paso:
 * las convierte en hash con este puerto y nunca las guarda ni registra (Art. IX, RNF-3). El
 * adaptador real usa Argon2id (plan §1).
 */
interface PasswordHasher
{
    /** Devuelve el hash de una clave en claro. */
    public function hash(string $plain): string;

    /** Comprueba una clave en claro contra su hash, sin revelar por qué falla (CA-01.2). */
    public function verify(string $plain, string $hash): bool;
}

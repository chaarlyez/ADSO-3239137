<?php

declare(strict_types=1);

namespace App\Application\Port;

/**
 * Puerto del «ahora» (architecture §2). La aplicación nunca llama a `now()` del sistema
 * directamente: pide el instante a este puerto para poder fijarlo en las pruebas (reloj fijo) y
 * garantizar UTC (RN-6). Lo implementa un reloj real del sistema en infraestructura.
 */
interface Clock
{
    /** El instante actual, en UTC. */
    public function now(): \DateTimeImmutable;
}

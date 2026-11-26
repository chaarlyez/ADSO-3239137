<?php

declare(strict_types=1);

namespace App\Infrastructure\Time;

use App\Application\Port\Clock;

/**
 * Adaptador real del puerto {@see Clock}: el «ahora» del sistema, siempre en UTC (RN-6). Es el único
 * sitio que llama al reloj del sistema; la aplicación lo recibe inyectado para poder fijarlo en pruebas.
 */
final class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}

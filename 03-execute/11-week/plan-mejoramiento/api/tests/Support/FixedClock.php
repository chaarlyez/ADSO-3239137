<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\Clock;

/**
 * Reloj fijo: devuelve siempre el mismo instante para que las pruebas de vencimiento y congelado
 * sean deterministas (plan §3). Avanzable con {@see advance()} para simular el paso del tiempo.
 */
final class FixedClock implements Clock
{
    public function __construct(private \DateTimeImmutable $now)
    {
    }

    public static function at(string $iso): self
    {
        return new self(new \DateTimeImmutable($iso, new \DateTimeZone('UTC')));
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }

    public function advance(string $interval): void
    {
        $this->now = $this->now->add(new \DateInterval($interval));
    }
}

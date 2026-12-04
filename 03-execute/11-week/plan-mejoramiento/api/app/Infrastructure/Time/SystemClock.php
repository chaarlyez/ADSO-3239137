<?php

declare(strict_types=1);

namespace App\Infrastructure\Time;

use App\Application\Port\Clock;

/**
 * Real adapter of the {@see Clock} port: the system's "now", always in UTC (RN-6). It is the only
 * place that calls the system clock; the application receives it injected so it can be pinned in
 * tests.
 */
final class SystemClock implements Clock
{
    public function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Port;

/**
 * Port for "now" (architecture §2). The application never calls the system `now()` directly: it
 * asks this port for the instant so it can be pinned in tests (fixed clock) and guarantee UTC
 * (RN-6). It is implemented by a real system clock in infrastructure.
 */
interface Clock
{
    /** The current instant, in UTC. */
    public function now(): \DateTimeImmutable;
}

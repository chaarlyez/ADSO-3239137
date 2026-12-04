<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\Clock;

/**
 * Fixed clock: it always returns the same instant so that the due-date and freezing tests are
 * deterministic (plan §3). Advanceable with {@see advance()} to simulate the passing of time.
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

<?php

declare(strict_types=1);

/**
 * A-3 (architecture §8) · Infrastructure is wired at a single composition point. Controllers and
 * adapters depend on the **ports** (application interfaces), not on each other by hand; the
 * `PortBindingsServiceProvider` is the one that decides which adapter fulfills each port.
 */

// Ports are interfaces (contracts), not concrete classes.
arch('ports are interfaces')
    ->expect('App\Application\Port')
    ->toBeInterfaces();

// The domain exposes its mutable entities as final or value classes; nothing from Illuminate inside.
arch('the domain does not use Eloquent')
    ->expect('App\Domain')
    ->not->toUse('Illuminate\Database\Eloquent\Model');

// The domain entities do not know the Eloquent models (which are infrastructure).
arch('the domain entities do not depend on the persistence models')
    ->expect('App\Domain')
    ->not->toUse('App\Infrastructure\Persistence\Eloquent');

<?php

declare(strict_types=1);

/**
 * A-1, A-2 (architecture §8) · The arrows always point inward. Verified with Pest's architecture
 * tests, in addition to the Deptrac contract (`deptrac.yaml`).
 */

// A-1: the domain is plain PHP. It knows nothing about the application, the infrastructure or the framework.
arch('the domain does not depend on outer layers or Illuminate')
    ->expect('App\Domain')
    ->not->toUse(['App\Application', 'App\Infrastructure', 'Illuminate']);

// A-2: the application defines the ports, but does not know who implements them or the framework.
arch('the application does not depend on infrastructure or Illuminate')
    ->expect('App\Application')
    ->not->toUse(['App\Infrastructure', 'Illuminate']);

// The use-case services talk to the outside only through the ports (DIP).
arch('the application services do not instantiate infrastructure')
    ->expect('App\Application\Service')
    ->not->toUse('App\Infrastructure');

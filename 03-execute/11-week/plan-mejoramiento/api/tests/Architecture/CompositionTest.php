<?php

declare(strict_types=1);

/**
 * A-3 (architecture §8) · La infraestructura se enlaza en un único punto de composición. Los
 * controladores y adaptadores dependen de los **puertos** (interfaces de la aplicación), no unos de
 * otros a dedo; el `PortBindingsServiceProvider` es quien decide qué adaptador cumple cada puerto.
 */

// Los puertos son interfaces (contratos), no clases concretas.
arch('los puertos son interfaces')
    ->expect('App\Application\Port')
    ->toBeInterfaces();

// El dominio expone sus entidades mutables como clases finales o de valor; nada de Illuminate dentro.
arch('el dominio no usa Eloquent')
    ->expect('App\Domain')
    ->not->toUse('Illuminate\Database\Eloquent\Model');

// Las entidades del dominio no conocen los modelos Eloquent (que son infraestructura).
arch('las entidades del dominio no dependen de los modelos de persistencia')
    ->expect('App\Domain')
    ->not->toUse('App\Infrastructure\Persistence\Eloquent');

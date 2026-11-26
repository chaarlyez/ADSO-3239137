<?php

declare(strict_types=1);

/**
 * A-1, A-2 (architecture §8) · Las flechas apuntan siempre hacia adentro. Se verifica con las pruebas
 * de arquitectura de Pest, además del contrato de Deptrac (`deptrac.yaml`).
 */

// A-1: el dominio es PHP puro. No conoce la aplicación, la infraestructura ni el framework.
arch('el dominio no depende de capas externas ni de Illuminate')
    ->expect('App\Domain')
    ->not->toUse(['App\Application', 'App\Infrastructure', 'Illuminate']);

// A-2: la aplicación define los puertos, pero no conoce quién los implementa ni el framework.
arch('la aplicación no depende de la infraestructura ni de Illuminate')
    ->expect('App\Application')
    ->not->toUse(['App\Infrastructure', 'Illuminate']);

// Los servicios de caso de uso hablan con el exterior solo por los puertos (DIP).
arch('los servicios de aplicación no instancian infraestructura')
    ->expect('App\Application\Service')
    ->not->toUse('App\Infrastructure');

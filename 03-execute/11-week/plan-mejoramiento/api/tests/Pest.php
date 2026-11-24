<?php

declare(strict_types=1);

/*
 * Configuración de Pest. Solo las pruebas que tocan el framework usan el TestCase de Laravel.
 * Las de dominio (tests/Unit) quedan fuera a propósito: son PHP puro, sin base ni servidor
 * (constitución, Art. I; plan §3), y corren con el TestCase de PHPUnit.
 */

uses(Tests\TestCase::class)->in('Feature', 'Application', 'Architecture');

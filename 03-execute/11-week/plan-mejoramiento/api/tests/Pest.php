<?php

declare(strict_types=1);

/*
 * Configuración de Pest. Solo las pruebas que tocan el framework usan el TestCase de Laravel.
 * Las de dominio (tests/Unit) y las de aplicación (tests/Application) quedan fuera a propósito: son
 * PHP puro con dobles en memoria de los puertos, sin base ni servidor (constitución, Art. I;
 * plan §3), y corren con el TestCase de PHPUnit. Los casos de uso se prueban contra los mismos
 * puertos que después implementa el adaptador real, sin cambiar sus expectativas (Art. IV, LSP).
 */

uses(Tests\TestCase::class)->in('Feature', 'Architecture');

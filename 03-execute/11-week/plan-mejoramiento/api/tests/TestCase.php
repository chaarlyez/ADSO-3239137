<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Caso base de las pruebas que necesitan el framework (Application con contenedor, Feature). Las
 * pruebas de dominio (`tests/Unit`) NO lo usan: son PHP puro y corren sin Laravel (Art. I).
 */
abstract class TestCase extends BaseTestCase
{
}

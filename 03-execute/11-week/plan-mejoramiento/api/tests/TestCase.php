<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * Base case for the tests that need the framework (Application with the container, Feature). The
 * domain tests (`tests/Unit`) do NOT use it: they are plain PHP and run without Laravel (Art. I).
 */
abstract class TestCase extends BaseTestCase
{
}

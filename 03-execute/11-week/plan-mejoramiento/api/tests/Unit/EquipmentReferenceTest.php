<?php

declare(strict_types=1);

use App\Domain\Catalog\Reference;
use App\Domain\Shared\DomainException;

/**
 * Test 2 of plan §3. The reference is 3 to 40 characters `[A-Z0-9-]`, stored in uppercase and
 * trimmed (CA-03.2).
 */

it('trims and uppercases', function () {
    expect(Reference::fromInput('  cam-001 ')->value)->toBe('CAM-001');
});

it('accepts letters, digits and hyphen', function () {
    expect(Reference::fromInput('MIC-12-A')->value)->toBe('MIC-12-A');
});

it('accepts the minimum and maximum length', function () {
    expect(Reference::fromInput('ABC')->value)->toBe('ABC')
        ->and(Reference::fromInput(str_repeat('A', 40))->value)->toBe(str_repeat('A', 40));
});

it('rejects fewer than 3 characters', function () {
    expect(fn () => Reference::fromInput('AB'))->toThrow(DomainException::class);
});

it('rejects more than 40 characters', function () {
    expect(fn () => Reference::fromInput(str_repeat('A', 41)))->toThrow(DomainException::class);
});

it('rejects characters outside the allowed set', function (string $raw) {
    expect(fn () => Reference::fromInput($raw))->toThrow(DomainException::class);
})->with([
    'inner space' => 'CAM 001',
    'underscore' => 'CAM_001',
    'accent' => 'CÁMARA',
    'symbol' => 'CAM#1',
]);

it('treats two references with the same normalized value as equal', function () {
    expect(Reference::fromInput('cam-1')->equals(Reference::fromInput('  CAM-1 ')))->toBeTrue();
});

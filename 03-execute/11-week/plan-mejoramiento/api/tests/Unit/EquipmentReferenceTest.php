<?php

declare(strict_types=1);

use App\Domain\Catalog\Reference;
use App\Domain\Shared\DomainException;

/**
 * Prueba 2 del plan §3. La referencia es de 3 a 40 caracteres `[A-Z0-9-]`, se guarda en
 * mayúsculas y recortada (CA-03.2).
 */

it('recorta y pasa a mayúsculas', function () {
    expect(Reference::fromInput('  cam-001 ')->value)->toBe('CAM-001');
});

it('acepta letras, dígitos y guion', function () {
    expect(Reference::fromInput('MIC-12-A')->value)->toBe('MIC-12-A');
});

it('acepta el mínimo y el máximo de longitud', function () {
    expect(Reference::fromInput('ABC')->value)->toBe('ABC')
        ->and(Reference::fromInput(str_repeat('A', 40))->value)->toBe(str_repeat('A', 40));
});

it('rechaza menos de 3 caracteres', function () {
    expect(fn () => Reference::fromInput('AB'))->toThrow(DomainException::class);
});

it('rechaza más de 40 caracteres', function () {
    expect(fn () => Reference::fromInput(str_repeat('A', 41)))->toThrow(DomainException::class);
});

it('rechaza caracteres fuera del conjunto permitido', function (string $raw) {
    expect(fn () => Reference::fromInput($raw))->toThrow(DomainException::class);
})->with([
    'espacio interno' => 'CAM 001',
    'guion bajo' => 'CAM_001',
    'acento' => 'CÁMARA',
    'símbolo' => 'CAM#1',
]);

it('considera iguales dos referencias con el mismo valor normalizado', function () {
    expect(Reference::fromInput('cam-1')->equals(Reference::fromInput('  CAM-1 ')))->toBeTrue();
});

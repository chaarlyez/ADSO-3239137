<?php

declare(strict_types=1);

use App\Application\Exception\ConflictException;
use App\Application\Port\TeacherRepository;
use App\Application\Service\CreateTeacherService;
use Tests\Support\InMemoryTeacherRepository;

/**
 * HU-05 · Gestionar docentes (CA-05.1, CA-05.3). El docente es un dato, no un usuario, y no se elimina.
 */
beforeEach(function (): void {
    $this->teachers = new InMemoryTeacherRepository();
    $this->service = new CreateTeacherService($this->teachers);
});

it('crea un docente con nombre y documento', function (): void {
    $teacher = $this->service->handle('Laura Gómez', '1075123456');

    expect($teacher->name())->toBe('Laura Gómez')
        ->and($teacher->document())->toBe('1075123456')
        ->and($teacher->id())->not->toBeNull();
});

it('rechaza un documento repetido con conflicto', function (): void {
    $this->service->handle('Laura Gómez', '1075123456');

    expect(fn () => $this->service->handle('Otra Persona', '1075123456'))
        ->toThrow(ConflictException::class, 'Ya existe un docente con ese documento.');
});

it('no ofrece forma de eliminar un docente', function (): void {
    // CA-05.3 / RN-5: el contrato del puerto no tiene método de borrado; es una garantía de diseño.
    $methods = array_map(
        static fn (ReflectionMethod $m): string => $m->getName(),
        (new ReflectionClass(TeacherRepository::class))->getMethods(),
    );

    expect($methods)->not->toContain('delete')
        ->and($methods)->not->toContain('remove');
});

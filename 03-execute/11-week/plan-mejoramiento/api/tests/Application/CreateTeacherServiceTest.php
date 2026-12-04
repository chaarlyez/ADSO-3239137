<?php

declare(strict_types=1);

use App\Application\Exception\ConflictException;
use App\Application\Port\TeacherRepository;
use App\Application\Service\CreateTeacherService;
use Tests\Support\InMemoryTeacherRepository;

/**
 * HU-05 · Manage teachers (CA-05.1, CA-05.3). The teacher is data, not a user, and is not deleted.
 */
beforeEach(function (): void {
    $this->teachers = new InMemoryTeacherRepository();
    $this->service = new CreateTeacherService($this->teachers);
});

it('creates a teacher with name and document', function (): void {
    $teacher = $this->service->handle('Laura Gómez', '1075123456');

    expect($teacher->name())->toBe('Laura Gómez')
        ->and($teacher->document())->toBe('1075123456')
        ->and($teacher->id())->not->toBeNull();
});

it('rejects a repeated document with a conflict', function (): void {
    $this->service->handle('Laura Gómez', '1075123456');

    expect(fn () => $this->service->handle('Otra Persona', '1075123456'))
        ->toThrow(ConflictException::class, 'Ya existe un docente con ese documento.');
});

it('offers no way to delete a teacher', function (): void {
    // CA-05.3 / RN-5: the port contract has no delete method; it is a design guarantee.
    $methods = array_map(
        static fn (ReflectionMethod $m): string => $m->getName(),
        (new ReflectionClass(TeacherRepository::class))->getMethods(),
    );

    expect($methods)->not->toContain('delete')
        ->and($methods)->not->toContain('remove');
});

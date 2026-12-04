<?php

declare(strict_types=1);

use App\Application\Exception\ValidationException;
use App\Application\Report\MostRequestedRow;
use App\Application\Service\MostRequestedReportService;
use Tests\Support\InMemoryReportRepository;

/**
 * HU-10 · Most-requested report (CA-10.1, CA-10.2). The service validates the range and delegates
 * the aggregate (one row per equipment and frozen category, from most to least) to the query adapter.
 */
it('returns the aggregated rows delivered by the repository, in order', function (): void {
    $rows = [
        new MostRequestedRow(1, 'Cámara Sony', 'CAM-1', 'Cámaras', 7),
        new MostRequestedRow(2, 'Micrófono Rode', 'MIC-1', 'Micrófonos', 3),
    ];
    $service = new MostRequestedReportService(new InMemoryReportRepository($rows));

    $result = $service->handle(
        new DateTimeImmutable('2026-11-01T00:00:00Z'),
        new DateTimeImmutable('2026-11-30T23:59:59Z'),
    );

    expect($result)->toHaveCount(2)
        ->and($result[0]->equipmentName)->toBe('Cámara Sony')
        ->and($result[0]->categoryName)->toBe('Cámaras')
        ->and($result[0]->times)->toBe(7)
        ->and($result[1]->times)->toBe(3);
});

it('rejects a range with the end date earlier than the start date', function (): void {
    $service = new MostRequestedReportService(new InMemoryReportRepository());

    expect(fn () => $service->handle(
        new DateTimeImmutable('2026-11-30T00:00:00Z'),
        new DateTimeImmutable('2026-11-01T00:00:00Z'),
    ))->toThrow(ValidationException::class, 'La fecha final no puede ser anterior a la inicial.');
});

it('returns an empty list when the range has no loans, without error', function (): void {
    $service = new MostRequestedReportService(new InMemoryReportRepository());

    $result = $service->handle(
        new DateTimeImmutable('2026-01-01T00:00:00Z'),
        new DateTimeImmutable('2026-01-31T00:00:00Z'),
    );

    expect($result)->toBe([]);
});

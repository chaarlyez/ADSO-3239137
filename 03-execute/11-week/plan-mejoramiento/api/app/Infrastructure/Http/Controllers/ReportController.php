<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controllers;

use App\Application\Service\MostRequestedReportService;
use App\Infrastructure\Http\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** HU-10 · Reporte de más solicitados, solo admin. Rango obligatorio; invertido → 422 (CA-10.2). */
final class ReportController
{
    public function mostRequested(Request $request, MostRequestedReportService $service): JsonResponse
    {
        $data = $request->validate([
            'from' => 'required|date',
            'to' => 'required|date',
        ]);

        $from = new \DateTimeImmutable($data['from']);
        $to = new \DateTimeImmutable($data['to']);
        $rows = array_map([Presenter::class, 'mostRequestedRow'], $service->handle($from, $to));

        return response()->json([
            'data' => $rows,
            'from' => Presenter::iso($from),
            'to' => Presenter::iso($to),
        ]);
    }
}

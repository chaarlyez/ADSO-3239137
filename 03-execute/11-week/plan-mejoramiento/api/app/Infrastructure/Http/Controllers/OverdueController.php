<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controllers;

use App\Application\Service\OverdueReportService;
use App\Infrastructure\Http\Support\Presenter;
use Illuminate\Http\JsonResponse;

/** HU-09 · Overdue. Unreturned lines with a passed due date, most days late first. */
final class OverdueController
{
    public function index(OverdueReportService $service): JsonResponse
    {
        $rows = array_map([Presenter::class, 'overdueRow'], $service->handle());

        return response()->json(['data' => $rows]);
    }
}

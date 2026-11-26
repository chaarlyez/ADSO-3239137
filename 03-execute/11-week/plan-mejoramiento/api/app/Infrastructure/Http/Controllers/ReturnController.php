<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controllers;

use App\Application\Port\Clock;
use App\Application\Port\LoanRepository;
use App\Application\Service\ReturnLineService;
use App\Infrastructure\Http\Support\Presenter;
use Illuminate\Http\JsonResponse;

/** HU-07 · Devolución de una línea. Suma 1 a las disponibles; devolver dos veces es 409 (CA-07.2). */
final class ReturnController
{
    public function store(int $id, ReturnLineService $return, LoanRepository $loans, Clock $clock): JsonResponse
    {
        $return->handle($id);
        $line = $loans->findLineById($id);

        return response()->json(Presenter::line($line, $clock->now()));
    }
}

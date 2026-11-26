<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controllers;

use App\Application\Port\Clock;
use App\Application\Service\GetLoanService;
use App\Application\Service\LendEquipmentService;
use App\Infrastructure\Http\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * HU-06, HU-08 · Préstamos. El usuario que presta sale del token (no del cuerpo). Las reglas de negocio
 * (1–2 líneas, sin repetir equipo, tope de 2, sin vencidos, descuento atómico) las impone el servicio.
 */
final class LoanController
{
    public function store(Request $request, LendEquipmentService $lend, Clock $clock): JsonResponse
    {
        $data = $request->validate([
            'teacherId' => 'required|integer',
            'equipmentIds' => 'required|array',
            'equipmentIds.*' => 'integer',
        ]);

        $createdBy = (int) $request->attributes->get('authUserId');
        $equipmentIds = array_map('intval', $data['equipmentIds']);

        $loan = $lend->handle((int) $data['teacherId'], $createdBy, $equipmentIds);

        return response()->json(Presenter::loan($loan, $clock->now()), 201);
    }

    public function show(int $id, GetLoanService $get, Clock $clock): JsonResponse
    {
        return response()->json(Presenter::loan($get->handle($id), $clock->now()));
    }
}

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
 * HU-06, HU-08 · Loans. The lending user comes from the token (not from the body). The business
 * rules (1–2 lines, no repeated equipment, cap of 2, no overdue items, atomic decrement) are
 * enforced by the service.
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

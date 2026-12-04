<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controllers;

use App\Application\Service\ChangeEquipmentTotalService;
use App\Application\Service\CreateEquipmentService;
use App\Application\Service\GetEquipmentService;
use App\Application\Service\SearchEquipmentService;
use App\Application\Service\SoftDeleteEquipmentService;
use App\Infrastructure\Http\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** HU-03, HU-04 · Equipment catalog. Create, total change and logical deletion are admin only; reading is shared. */
final class EquipmentController
{
    public function store(Request $request, CreateEquipmentService $create): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string',
            'reference' => 'required|string',
            'categoryId' => 'required|integer',
            'totalUnits' => 'required|integer',
        ]);

        $equipment = $create->handle($data['name'], $data['reference'], (int) $data['categoryId'], (int) $data['totalUnits']);

        return response()->json(Presenter::equipment($equipment), 201);
    }

    public function update(Request $request, int $id, ChangeEquipmentTotalService $changeTotal): JsonResponse
    {
        $data = $request->validate(['totalUnits' => 'required|integer']);
        $equipment = $changeTotal->handle($id, (int) $data['totalUnits']);

        return response()->json(Presenter::equipment($equipment));
    }

    public function destroy(int $id, SoftDeleteEquipmentService $delete): JsonResponse
    {
        $delete->handle($id);

        return response()->json(null, 204);
    }

    public function index(Request $request, SearchEquipmentService $search): JsonResponse
    {
        $categoryId = $request->query('categoryId');
        $page = $search->handle(
            $request->query('q'),
            $categoryId !== null ? (int) $categoryId : null,
            (int) $request->query('page', 1),
            (int) $request->query('size', 20),
        );

        return response()->json(Presenter::page($page, [Presenter::class, 'equipment']));
    }

    public function show(int $id, GetEquipmentService $get): JsonResponse
    {
        return response()->json(Presenter::equipment($get->handle($id)));
    }
}

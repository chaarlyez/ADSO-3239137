<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controllers;

use App\Application\Service\CreateTeacherService;
use App\Application\Service\SearchTeacherService;
use App\Infrastructure\Http\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** HU-05 · Teachers. Create and list: admin and assistant. There is no deletion (CA-05.3). */
final class TeacherController
{
    public function store(Request $request, CreateTeacherService $create): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string',
            'document' => 'required|string',
        ]);

        $teacher = $create->handle($data['name'], $data['document']);

        return response()->json(Presenter::teacher($teacher), 201);
    }

    public function index(Request $request, SearchTeacherService $search): JsonResponse
    {
        $page = $search->handle(
            $request->query('q'),
            (int) $request->query('page', 1),
            (int) $request->query('size', 20),
        );

        return response()->json(Presenter::page($page, [Presenter::class, 'teacher']));
    }
}

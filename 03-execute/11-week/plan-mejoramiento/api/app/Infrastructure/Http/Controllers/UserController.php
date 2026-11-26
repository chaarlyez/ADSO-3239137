<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controllers;

use App\Application\Service\CreateUserService;
use App\Infrastructure\Http\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** HU-02 · Alta de auxiliares, solo admin. La clave nunca se devuelve (RNF-3). */
final class UserController
{
    public function store(Request $request, CreateUserService $create): JsonResponse
    {
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
            'role' => 'required|string',
        ]);

        $user = $create->handle($data['username'], $data['password'], $data['role']);

        return response()->json(Presenter::user($user), 201);
    }
}

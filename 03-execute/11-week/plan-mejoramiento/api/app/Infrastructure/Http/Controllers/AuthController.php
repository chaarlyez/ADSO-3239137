<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controllers;

use App\Application\Port\Clock;
use App\Application\Service\LoginService;
use App\Infrastructure\Http\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** HU-01 · Session. `POST /api/auth/login` is public (CA-01.3). */
final class AuthController
{
    public function login(Request $request, LoginService $login, Clock $clock): JsonResponse
    {
        $data = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $session = $login->handle($data['username'], $data['password']);
        $expiresAt = $clock->now()->add(new \DateInterval('PT' . (int) config('jwt.ttl') . 'S'));

        return response()->json([
            'token' => $session->token,
            'role' => $session->role->value,
            'expiresAt' => Presenter::iso($expiresAt),
        ]);
    }
}

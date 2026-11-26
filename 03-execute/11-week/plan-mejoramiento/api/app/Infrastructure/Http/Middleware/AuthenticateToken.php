<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Middleware;

use App\Application\Exception\UnauthorizedException;
use App\Application\Port\TokenIssuer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Valida el token de sesión antes del controlador (CA-01.3, architecture §7). Sin `Authorization:
 * Bearer`, o con un token inválido o expirado, lanza 401. Si es válido, deja en la petición el id del
 * usuario y su rol (que salen del token, no del cuerpo) para que los controladores no confíen en nada
 * que venga del cliente.
 */
final class AuthenticateToken
{
    public function __construct(private readonly TokenIssuer $tokens)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $claims = $token === null ? null : $this->tokens->validate($token);

        if ($claims === null) {
            throw new UnauthorizedException('Falta el token o es inválido.');
        }

        $request->attributes->set('authUserId', $claims->userId);
        $request->attributes->set('authRole', $claims->role);

        return $next($request);
    }
}

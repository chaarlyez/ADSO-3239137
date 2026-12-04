<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Middleware;

use App\Application\Exception\UnauthorizedException;
use App\Application\Port\TokenIssuer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Validates the session token before the controller (CA-01.3, architecture §7). Without an
 * `Authorization: Bearer` header, or with an invalid or expired token, it throws 401. If valid, it
 * leaves the user id and role on the request (which come from the token, not from the body) so that
 * controllers do not trust anything coming from the client.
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

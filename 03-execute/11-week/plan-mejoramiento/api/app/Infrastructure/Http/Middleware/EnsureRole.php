<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Middleware;

use App\Application\Exception\ForbiddenException;
use App\Application\Exception\UnauthorizedException;
use App\Domain\User\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires a specific role, after {@see AuthenticateToken} (CA-01.3). With the correct role it lets
 * the request through; with an insufficient role it throws 403. It is used for the admin-only
 * routes; the shared ones (admin and assistant) only require a token.
 */
final class EnsureRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $current = $request->attributes->get('authRole');

        if (!$current instanceof Role) {
            throw new UnauthorizedException('Falta el token o es inválido.');
        }
        if ($current->value !== $role) {
            throw new ForbiddenException('No tenés permiso para esta operación.');
        }

        return $next($request);
    }
}

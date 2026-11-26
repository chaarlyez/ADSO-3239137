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
 * Exige un rol concreto, después de {@see AuthenticateToken} (CA-01.3). Con el rol correcto deja pasar;
 * con un rol insuficiente lanza 403. Se usa para las rutas solo-admin; las compartidas (admin y
 * auxiliar) solo exigen token.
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

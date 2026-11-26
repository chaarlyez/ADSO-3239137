<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\UnauthorizedException;
use App\Application\Port\PasswordHasher;
use App\Application\Port\TokenIssuer;
use App\Application\Port\UserRepository;
use App\Application\Result\Session;

/**
 * Inicia sesión (HU-01). Con credenciales válidas emite un token de 8 horas con el rol dentro
 * (CA-01.1). Con credenciales inválidas lanza {@see UnauthorizedException} con un mensaje que **no**
 * dice si falló el usuario o la clave (CA-01.2): el mismo mensaje para «no existe» y «clave mala».
 */
final readonly class LoginService
{
    public function __construct(
        private UserRepository $users,
        private PasswordHasher $hasher,
        private TokenIssuer $tokens,
    ) {
    }

    public function handle(string $username, string $password): Session
    {
        $normalized = strtolower(trim($username));
        $user = $this->users->findByUsername($normalized);

        // Un solo camino de fallo: no se revela si el usuario no existe o la clave es incorrecta.
        if ($user === null || !$this->hasher->verify($password, $user->passwordHash())) {
            throw new UnauthorizedException('Usuario o contraseña inválidos.');
        }

        $token = $this->tokens->issue((int) $user->id(), $user->role());

        return new Session($token, $user->role());
    }
}

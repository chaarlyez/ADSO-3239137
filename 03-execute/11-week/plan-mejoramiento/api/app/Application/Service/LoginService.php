<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\UnauthorizedException;
use App\Application\Port\PasswordHasher;
use App\Application\Port\TokenIssuer;
use App\Application\Port\UserRepository;
use App\Application\Result\Session;

/**
 * Signs in (HU-01). With valid credentials it issues an 8-hour token with the role inside
 * (CA-01.1). With invalid credentials it throws {@see UnauthorizedException} with a message that
 * does **not** say whether the username or the password failed (CA-01.2): the same message for
 * "does not exist" and "wrong password".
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

        // A single failure path: it does not reveal whether the user does not exist or the password is wrong.
        if ($user === null || !$this->hasher->verify($password, $user->passwordHash())) {
            throw new UnauthorizedException('Usuario o contraseña inválidos.');
        }

        $token = $this->tokens->issue((int) $user->id(), $user->role());

        return new Session($token, $user->role());
    }
}

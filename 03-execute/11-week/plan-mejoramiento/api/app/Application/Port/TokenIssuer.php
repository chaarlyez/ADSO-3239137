<?php

declare(strict_types=1);

namespace App\Application\Port;

use App\Application\Security\TokenClaims;
use App\Domain\User\Role;

/**
 * Port for issuing and validating the session token (architecture §2). The role travels inside the
 * token, not in the request body (architecture §7). The real adapter is JWT with an 8-hour lifetime
 * (CA-01.1, plan §1); the signing key comes from the environment (Art. IX).
 */
interface TokenIssuer
{
    /** Issues a token for the user with their role, valid for 8 hours (CA-01.1). */
    public function issue(int $userId, Role $role): string;

    /** The claims if the token is valid and not expired; `null` in any other case (CA-01.3). */
    public function validate(string $token): ?TokenClaims;
}

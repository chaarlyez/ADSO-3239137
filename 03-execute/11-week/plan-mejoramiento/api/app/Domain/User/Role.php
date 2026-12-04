<?php

declare(strict_types=1);

namespace App\Domain\User;

/**
 * Role of a system user (spec §1). `admin` is provisioned by the deployment from environment
 * variables; **no one grants it at runtime** (CA-02.3). A teacher has no role: it is not a user.
 */
enum Role: string
{
    case Admin = 'admin';
    case Assistant = 'assistant';
}

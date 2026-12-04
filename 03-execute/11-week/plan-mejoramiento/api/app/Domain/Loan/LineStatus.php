<?php

declare(strict_types=1);

namespace App\Domain\Loan;

/**
 * Status of a line (data-model §8). Derived, not stored (Art. VII):
 * returned → `returned`; unreturned and overdue → `overdue`; otherwise → `open`.
 */
enum LineStatus: string
{
    case Open = 'open';
    case Overdue = 'overdue';
    case Returned = 'returned';
}

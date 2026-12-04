<?php

declare(strict_types=1);

namespace App\Domain\Loan;

/**
 * Status of a loan (CA-08.1). It is **computed** from the lines, never stored
 * (Art. VII; data-model §8): there is no `status` column.
 */
enum LoanStatus: string
{
    case Open = 'open';
    case Overdue = 'overdue';
    case Closed = 'closed';
}

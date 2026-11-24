<?php

declare(strict_types=1);

namespace App\Domain\Loan;

/**
 * Estado de un préstamo (CA-08.1). Se **calcula** desde las líneas, nunca se almacena
 * (Art. VII; data-model §8): no hay columna `status`.
 */
enum LoanStatus: string
{
    case Open = 'open';
    case Overdue = 'overdue';
    case Closed = 'closed';
}

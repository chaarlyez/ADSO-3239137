<?php

declare(strict_types=1);

namespace App\Domain\Loan;

/**
 * Estado de una línea (data-model §8). Derivado, no almacenado (Art. VII):
 * devuelta → `returned`; sin devolver y vencida → `overdue`; en otro caso → `open`.
 */
enum LineStatus: string
{
    case Open = 'open';
    case Overdue = 'overdue';
    case Returned = 'returned';
}

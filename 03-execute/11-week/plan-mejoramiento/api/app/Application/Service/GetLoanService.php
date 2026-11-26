<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\NotFoundException;
use App\Application\Port\LoanRepository;
use App\Domain\Loan\Loan;

/**
 * Consulta un préstamo con sus líneas (HU-08, CA-08.1). El estado (`open`/`overdue`/`closed`) lo
 * calcula la raíz {@see Loan::status()} con el instante actual; no se almacena (CA-08.3, Art. VII).
 */
final readonly class GetLoanService
{
    public function __construct(private LoanRepository $loans)
    {
    }

    public function handle(int $loanId): Loan
    {
        $loan = $this->loans->findById($loanId);
        if ($loan === null) {
            throw new NotFoundException('El préstamo no existe.');
        }

        return $loan;
    }
}

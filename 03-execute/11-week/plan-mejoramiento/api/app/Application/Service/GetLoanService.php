<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Exception\NotFoundException;
use App\Application\Port\LoanRepository;
use App\Domain\Loan\Loan;

/**
 * Looks up a loan with its lines (HU-08, CA-08.1). The status (`open`/`overdue`/`closed`) is
 * computed by the {@see Loan::status()} root with the current instant; it is not stored (CA-08.3,
 * Art. VII).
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

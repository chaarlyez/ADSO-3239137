<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Port\TeacherRepository;
use App\Application\Query\Paginated;

/**
 * Lista y busca docentes por nombre o documento, paginado (HU-05, CA-05.2). El tamaño de página se
 * acota a 50 y la página mínima es 1.
 */
final readonly class SearchTeacherService
{
    private const MAX_SIZE = 50;

    public function __construct(private TeacherRepository $teachers)
    {
    }

    public function handle(?string $text, int $page, int $size): Paginated
    {
        $page = max(1, $page);
        $size = max(1, min(self::MAX_SIZE, $size));

        return $this->teachers->search($text, $page, $size);
    }
}

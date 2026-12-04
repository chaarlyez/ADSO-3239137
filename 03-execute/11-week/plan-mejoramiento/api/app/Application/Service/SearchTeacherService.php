<?php

declare(strict_types=1);

namespace App\Application\Service;

use App\Application\Port\TeacherRepository;
use App\Application\Query\Paginated;

/**
 * Lists and searches teachers by name or document, paginated (HU-05, CA-05.2). The page size is
 * capped at 50 and the minimum page is 1.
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

<?php

declare(strict_types=1);

namespace App\Application\Port;

/**
 * Photo storage port (architecture §2). It stores the already-validated binary (JPG/PNG, ≤ 2 MB)
 * and returns an **opaque key** that is the only thing the database keeps (CA-03.4). Swapping local
 * disk for S3 touches only the adapter (Art. IV, OCP).
 */
interface PhotoStorage
{
    /** Stores the photo and returns its opaque key (never an empty string). */
    public function store(string $binary, string $extension): string;
}

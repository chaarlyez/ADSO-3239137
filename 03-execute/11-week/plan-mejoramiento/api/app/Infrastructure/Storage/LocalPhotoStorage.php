<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use App\Application\Port\PhotoStorage;
use Illuminate\Support\Facades\Storage;

/**
 * Adapter of the {@see PhotoStorage} port over local disk. It stores the already-validated binary and
 * returns an OPAQUE KEY (never a path nor an empty string, CA-03.4). Switching to S3 touches only
 * this adapter and one composition line (Art. IV, OCP).
 */
final class LocalPhotoStorage implements PhotoStorage
{
    public function store(string $binary, string $extension): string
    {
        $extension = strtolower(preg_replace('/[^a-z0-9]/i', '', $extension) ?: 'bin');
        $key = 'eq/' . bin2hex(random_bytes(8)) . '.' . $extension;

        Storage::disk('local')->put('photos/' . $key, $binary);

        return $key;
    }
}

<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\PhotoStorage;

/**
 * In-memory photo store: stores the binary and returns an opaque key (CA-03.4). It does not touch
 * disk; it lets us check that the service delegates storage without coupling to the file system.
 */
final class FakePhotoStorage implements PhotoStorage
{
    /** @var array<string, string> opaque key => binary */
    public array $stored = [];

    public function store(string $binary, string $extension): string
    {
        $key = 'photos/' . substr(md5($binary), 0, 12) . ($extension !== '' ? '.' . $extension : '');
        $this->stored[$key] = $binary;

        return $key;
    }
}

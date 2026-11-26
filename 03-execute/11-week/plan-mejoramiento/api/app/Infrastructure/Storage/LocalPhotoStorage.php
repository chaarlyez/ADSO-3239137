<?php

declare(strict_types=1);

namespace App\Infrastructure\Storage;

use App\Application\Port\PhotoStorage;
use Illuminate\Support\Facades\Storage;

/**
 * Adaptador del puerto {@see PhotoStorage} sobre el disco local. Guarda el binario ya validado y
 * devuelve una CLAVE OPACA (nunca una ruta ni una cadena vacía, CA-03.4). Cambiar a S3 toca solo este
 * adaptador y una línea de composición (Art. IV, OCP).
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

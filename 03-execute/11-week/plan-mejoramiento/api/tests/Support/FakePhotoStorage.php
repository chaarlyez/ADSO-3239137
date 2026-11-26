<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Port\PhotoStorage;

/**
 * Almacén de fotos en memoria: guarda el binario y devuelve una clave opaca (CA-03.4). No toca el
 * disco; permite comprobar que el servicio delega el guardado sin acoplarse al sistema de archivos.
 */
final class FakePhotoStorage implements PhotoStorage
{
    /** @var array<string, string> clave opaca => binario */
    public array $stored = [];

    public function store(string $binary, string $extension): string
    {
        $key = 'photos/' . substr(md5($binary), 0, 12) . ($extension !== '' ? '.' . $extension : '');
        $this->stored[$key] = $binary;

        return $key;
    }
}

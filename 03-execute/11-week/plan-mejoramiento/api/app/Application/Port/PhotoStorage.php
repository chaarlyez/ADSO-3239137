<?php

declare(strict_types=1);

namespace App\Application\Port;

/**
 * Puerto de almacenamiento de fotos (architecture §2). Guarda el binario ya validado (JPG/PNG,
 * ≤ 2 MB) y devuelve una **clave opaca** que es lo único que la base conserva (CA-03.4). Cambiar
 * disco local por S3 toca solo el adaptador (Art. IV, OCP).
 */
interface PhotoStorage
{
    /** Guarda la foto y devuelve su clave opaca (nunca una cadena vacía). */
    public function store(string $binary, string $extension): string;
}

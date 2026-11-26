<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * La operación choca con el estado actual: nombre o documento repetido, sin unidades disponibles,
 * línea ya devuelta, baja de un equipo con préstamos abiertos, docente con vencidos. Infraestructura
 * la traduce a 409 (CA-02.2, CA-03.5, CA-05.1, CA-06.3, CA-06.5, CA-07.2).
 */
final class ConflictException extends ApplicationException
{
}

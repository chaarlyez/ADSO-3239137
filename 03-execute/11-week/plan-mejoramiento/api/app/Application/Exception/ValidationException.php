<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * La petición es coherente pero rompe una regla de negocio de entrada: pedir rol `admin` por la API,
 * repetir equipo en un préstamo, superar el tope de 2 sin devolver, rango de fechas invertido.
 * Infraestructura la traduce a 422 (CA-02.3, CA-06.2, CA-06.4, CA-10.2).
 */
final class ValidationException extends ApplicationException
{
}

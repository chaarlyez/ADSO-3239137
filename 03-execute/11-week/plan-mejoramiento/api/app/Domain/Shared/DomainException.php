<?php

declare(strict_types=1);

namespace App\Domain\Shared;

/**
 * Violación de una invariante del dominio (constitución, Art. I: PHP puro, sin Illuminate).
 *
 * El mensaje es texto para el usuario y por eso va en español (Art. XI). La capa de
 * infraestructura traduce esta excepción al cuerpo único de error (RNF-4); el dominio no
 * conoce códigos HTTP.
 */
final class DomainException extends \DomainException
{
}

<?php

declare(strict_types=1);

namespace App\Application\Exception;

/**
 * Raíz de los fallos de **caso de uso** (architecture §6). A diferencia de la
 * {@see \App\Domain\Shared\DomainException} (una invariante rota del dominio), estas marcan
 * situaciones de la coordinación: no encontrado, conflicto, no autenticado, prohibido, inválido.
 *
 * La aplicación no conoce códigos HTTP (Art. XI): es la capa de infraestructura la que traduce
 * **cada subclase** al estado del cuerpo único de error (RNF-4). El mensaje es texto para el
 * usuario y va en español (Art. VI, RN-6).
 */
abstract class ApplicationException extends \RuntimeException
{
}

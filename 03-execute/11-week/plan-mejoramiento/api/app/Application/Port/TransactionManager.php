<?php

declare(strict_types=1);

namespace App\Application\Port;

/**
 * Puerto de frontera transaccional (architecture §5). El préstamo descuenta unidades y crea la
 * cabecera con sus líneas en **una sola** transacción: si algo lanza, no se registra nada
 * (CA-06.3). El adaptador real envuelve `DB::transaction`; el fake de test ejecuta la operación
 * tal cual.
 *
 * @template T
 */
interface TransactionManager
{
    /**
     * Ejecuta la operación dentro de una transacción y devuelve su resultado; revierte si lanza.
     *
     * @param callable(): T $operation
     * @return T
     */
    public function run(callable $operation): mixed;
}

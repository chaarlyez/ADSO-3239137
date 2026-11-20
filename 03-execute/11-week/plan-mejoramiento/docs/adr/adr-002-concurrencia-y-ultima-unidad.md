# ADR-002 — La última unidad se resuelve con un descuento atómico condicional

**Estado:** aceptada · **Fecha:** 2026-11-19

## Contexto
Dos auxiliares pueden prestar la **última unidad** de un equipo en el mismo instante (RNF-2). Si cada uno lee «disponibles = 1»
y luego resta, ambos creen que ganaron y las disponibles quedan en `-1`: datos corruptos. Hay que garantizar que **uno gana y
el otro recibe 409**, sin bloquear de más.

## Decisión
El descuento no se hace leyendo y luego escribiendo, sino en **una sola sentencia condicional** dentro de la transacción del
préstamo:

```sql
UPDATE equipment
   SET available_units = available_units - 1
 WHERE id = :id AND available_units > 0;
```

Se mira **cuántas filas afectó**: 1 → la unidad es tuya; 0 → no había unidad → se aborta **toda** la transacción del préstamo y
se responde `409` (CA-06.3). El `CHECK available_units >= 0` de la base es la red final: aunque el código fallara, el motor
rechaza un valor negativo.

## Consecuencias
- **A favor:** correcto bajo concurrencia sin bloqueos explícitos; el perdedor falla limpio con 409; si el préstamo tiene dos
  líneas y la segunda no tiene unidades, la transacción revierte la primera (no se registra nada).
- **En contra:** el cliente que pierde debe reintentar; el caso se cubre con una prueba concurrente, no basta la revisión visual.

## Alternativas descartadas
- **Leer y después escribir (`SELECT` y luego `UPDATE`):** la condición de carrera que justamente queremos evitar.
- **`SELECT … FOR UPDATE`:** correcto, pero bloquea la fila y es más pesado de lo necesario para un decremento de uno.
- **Validar solo en la aplicación:** una regla que solo vive en código no protege los datos (Artículo VI).

## Verificación
Prueba concurrente (RNF-2): dos solicitudes a la última unidad en paralelo → exactamente una 201 y una 409; `available_units`
nunca baja de 0 (`data-model.md` §10, V-1).

# ADR-003 — Los equipos se dan de baja de forma lógica, no se borran

**Estado:** aceptada · **Fecha:** 2026-11-19

## Contexto
Un equipo puede dejar de usarse, pero sus **préstamos pasados deben seguir existiendo** (RN-5): un reporte histórico y una
línea de préstamo vieja no pueden quedar apuntando a un equipo que ya no está. A la vez, la referencia de un equipo es **única
entre los activos** (CA-03.2), así que una referencia liberada por una baja debería poder reutilizarse.

## Decisión
Eliminar un equipo es marcar `deleted_at` con la fecha actual (**baja lógica**), no un `DELETE` físico (CA-03.5):
- El catálogo y las búsquedas filtran `WHERE deleted_at IS NULL`; el equipo dado de baja desaparece de ahí y da `404` por id
  (CA-04.3).
- Las líneas de préstamo guardan `equipment_id` y además los valores **congelados**, así que un préstamo viejo se lee entero
  aunque el equipo esté de baja.
- La unicidad de referencia se declara con un **índice parcial** `UNIQUE (reference) WHERE deleted_at IS NULL`: dos activos no
  pueden repetirla, pero una baja la libera.
- Un equipo con **préstamos abiertos no se da de baja** → `409` (CA-03.5).

## Consecuencias
- **A favor:** historial íntegro; referencias reutilizables tras la baja; sin borrados en cascada peligrosos.
- **En contra:** toda consulta de catálogo debe recordar el filtro `deleted_at IS NULL`; se centraliza en el repositorio para no
  olvidarlo.

## Alternativas descartadas
- **`DELETE` físico:** rompería las líneas de préstamo históricas y los reportes (viola RN-5).
- **Unicidad total de la referencia:** impediría reutilizar la referencia de un equipo retirado.

## Verificación
Crear dos equipos activos con la misma referencia → `409`; dar de baja uno y volver a crearla → se permite (`data-model.md` §10,
V-3). Un equipo con préstamo abierto rechaza la baja con `409`.

# ADR-001 — Las migraciones son dueñas del esquema; `infra` levanta un motor vacío

**Estado:** aceptada · **Fecha:** 2026-11-19

## Contexto
El esquema (tablas, índices, restricciones, extensiones y la semilla de categorías) puede nacer en dos sitios: en un script SQL
de `infra` que corre al crear el contenedor, o en las migraciones de Laravel. Tenerlo en los dos lleva a que discrepen y nadie
sepa cuál manda.

## Decisión
Todo el DDL vive en las **migraciones de Laravel** (`api/database/migrations/`). El repositorio `infra` levanta una PostgreSQL
**vacía**: solo configura el motor, el usuario y la base, sin un solo `CREATE TABLE`. El esquema aparece cuando `php artisan
migrate` corre al arrancar la API.

## Consecuencias
- **A favor:** una única fuente del esquema; el mismo DDL en desarrollo, pruebas y despliegue; versionado y reversible
  (`migrate:rollback`); las pruebas levantan el esquema real sin depender de `infra`.
- **En contra:** la base no está «lista» hasta que migra la API; el arranque ordena primero la base, luego las migraciones.

## Alternativas descartadas
- **DDL en `infra` (script de init de Postgres):** acopla el esquema al contenedor, no se versiona con el código y se desincroniza.
- **Esquema a mano en producción:** irreproducible; prohibido por el Artículo X (gana el motor, pero el motor lo define la migración).

## Verificación
`grep -ri "create table" infra/` no devuelve nada (constitución, Artículo V; `data-model.md` §10, V-7).

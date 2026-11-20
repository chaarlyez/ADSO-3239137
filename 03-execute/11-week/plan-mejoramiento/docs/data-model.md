# Modelo de datos — av-equipment

**El único sitio donde vive el esquema.** Si la base y este documento discrepan, gana la base y se corrige el documento
([constitución](constitution.md), Artículo X). Todo el DDL —tablas, restricciones, índices, extensiones y semilla— vive en las
**migraciones de Laravel** (`api/database/migrations/`); `infra` levanta un motor **vacío** ([ADR-001](adr/adr-001-propiedad-del-esquema.md)).

Motor: **PostgreSQL**. Las fechas son `timestamptz` (instantes UTC, RN-6). Las claves primarias son `bigint` autoincremental
(`bigserial`); los identificadores que viajan al cliente son esos enteros.

---

## 1. Diagrama de relaciones

```
categories ──< equipment ──< loan_lines >── loans >── teachers
                                                │
                                              users (created_by)
```

- Un **equipo** pertenece a una **categoría**; una categoría agrupa muchos equipos.
- Un **préstamo** es de un **docente** y lo registra un **usuario**; tiene de 1 a 2 **líneas**.
- Una **línea** referencia un **equipo** y congela su nombre, referencia y categoría.

---

## 2. `categories` — las cinco categorías fijas

Catálogo cerrado. Lo siembra la migración; la API no lo crea ni lo borra (fuera de alcance, §2 de la spec).

| Columna | Tipo | Nulo | Descripción | Restricciones |
|---|---|---|---|---|
| `id` | bigserial | No | Identificador | PK |
| `code` | varchar(20) | No | Clave estable en inglés (`cameras`, `microphones`, `lights`, `projectors`, `tripods`) | UNIQUE |
| `name` | varchar(40) | No | Nombre para el usuario, en español (`Cámaras`, `Micrófonos`, `Luces`, `Proyectores`, `Trípodes`) | — |

**Semilla (migración):** cinco filas, en este orden. El `name` es el que una línea de préstamo congela (§6).

## 3. `users` — administradores y auxiliares

El docente **no** es usuario (§1 de la spec). El `admin` lo provisiona el despliegue desde variables de entorno; nadie lo crea
por la API (HU-02, CA-02.3).

| Columna | Tipo | Nulo | Descripción | Restricciones |
|---|---|---|---|---|
| `id` | bigserial | No | Identificador | PK |
| `username` | varchar(50) | No | En minúsculas y recortado | UNIQUE |
| `password_hash` | varchar(255) | No | Hash Argon2id. **Nunca** se devuelve ni se registra (Art. IX, RNF-3) | — |
| `role` | varchar(20) | No | `admin` o `assistant` | CHECK `role IN ('admin','assistant')` |
| `created_at` | timestamptz | No | Alta | Default `now()` |

## 4. `teachers` — docentes

Un docente es un dato, no un usuario. **No se elimina** (HU-05, CA-05.3; RN-5).

| Columna | Tipo | Nulo | Descripción | Restricciones |
|---|---|---|---|---|
| `id` | bigserial | No | Identificador | PK |
| `name` | varchar(120) | No | Nombre, recortado | — |
| `document` | varchar(30) | No | Documento de identidad, recortado | UNIQUE |
| `created_at` | timestamptz | No | Alta | Default `now()` |

## 5. `equipment` — catálogo de equipos

Baja **lógica** ([ADR-003](adr/adr-003-baja-logica.md)): `deleted_at` marca el equipo como inactivo pero lo conserva para los
préstamos pasados (HU-03, CA-03.5; RN-5).

| Columna | Tipo | Nulo | Descripción | Restricciones |
|---|---|---|---|---|
| `id` | bigserial | No | Identificador | PK |
| `name` | varchar(120) | No | Nombre, recortado | — |
| `reference` | varchar(40) | No | 3–40 caracteres `[A-Z0-9-]`, en mayúsculas y recortada | CHECK longitud y patrón; único entre activos (§9) |
| `category_id` | bigint | No | Categoría | FK → `categories(id)` |
| `total_units` | int | No | Total de unidades | CHECK `total_units >= 1` |
| `available_units` | int | No | Unidades disponibles | CHECK `available_units >= 0 AND available_units <= total_units` (RN-1) |
| `photo_key` | varchar(255) | **Sí** | Clave opaca de la foto; `null` sin foto, nunca cadena vacía (CA-03.4) | CHECK `photo_key <> ''` |
| `deleted_at` | timestamptz | **Sí** | `null` = activo; con fecha = dado de baja | — |
| `created_at` | timestamptz | No | Alta | Default `now()` |

**No existe** columna de marca, año ni número de serie (§2 de la spec, fuera de alcance).

## 6. `loans` — préstamos (cabecera)

Un préstamo **no se edita ni se borra** (HU-06, CA-06.7; RN-5). Su estado (`open`, `overdue`, `closed`) **no es una columna**:
se calcula desde las líneas (Art. VII; §8).

| Columna | Tipo | Nulo | Descripción | Restricciones |
|---|---|---|---|---|
| `id` | bigserial | No | Identificador | PK |
| `teacher_id` | bigint | No | Docente del préstamo | FK → `teachers(id)` |
| `created_by` | bigint | No | Usuario que lo registró | FK → `users(id)` |
| `loaned_at` | timestamptz | No | Instante del préstamo (UTC) | Default `now()` |

## 7. `loan_lines` — líneas del préstamo

Cada línea presta **una** unidad de un equipo y **congela** el nombre, la referencia y el nombre de categoría del instante del
préstamo ([ADR-004](adr/adr-004-reporte-agregado-y-congelado.md); RN-4). No hay columna de estado ni de días de retraso: se
calculan (Art. VII).

| Columna | Tipo | Nulo | Descripción | Restricciones |
|---|---|---|---|---|
| `id` | bigserial | No | Identificador | PK |
| `loan_id` | bigint | No | Préstamo al que pertenece | FK → `loans(id)` |
| `equipment_id` | bigint | No | Equipo prestado (referencia viva, para devolver unidades) | FK → `equipment(id)` |
| `equipment_name` | varchar(120) | No | Nombre **congelado** | — |
| `equipment_reference` | varchar(40) | No | Referencia **congelada** | — |
| `category_name` | varchar(40) | No | Nombre de categoría **congelado** | — |
| `due_at` | timestamptz | No | Vencimiento = `loaned_at + 3 días` (RN-2, CA-06.6) | — |
| `returned_at` | timestamptz | **Sí** | `null` = sin devolver; con fecha = devuelta (HU-07) | — |

**Unicidad:** `(loan_id, equipment_id)` es único → no se repite el mismo equipo en un préstamo (CA-06.2). El límite de 1 a 2
líneas por préstamo (CA-06.1) lo valida la aplicación, no la base.

---

## 8. Lo que se calcula (nunca se almacena)

| Derivado | Fórmula | Dónde |
|---|---|---|
| Estado de una línea | `returned_at IS NOT NULL` → cerrada; si no y `due_at < now()` → vencida; si no → abierta | Consulta / dominio |
| Estado de un préstamo | Todas las líneas cerradas → `closed`; alguna vencida → `overdue`; si no → `open` (CA-08.1) | Consulta / dominio |
| Días de retraso | `floor((now() - due_at) / 1 día)` sobre líneas sin devolver y vencidas (CA-09.1) | Consulta de vencidos |
| Equipos sin devolver por docente | `count(loan_lines WHERE returned_at IS NULL)` del docente (CA-06.4) | Validación de préstamo |

## 9. Índices y restricciones de unicidad

| Nombre | Tabla | Definición | Para qué |
|---|---|---|---|
| `users_username_unique` | `users` | UNIQUE (`username`) | Usuario único (CA-02.2) |
| `teachers_document_unique` | `teachers` | UNIQUE (`document`) | Documento único (CA-05.1) |
| `equipment_reference_active_unique` | `equipment` | UNIQUE (`reference`) **WHERE `deleted_at IS NULL`** | Referencia única solo entre **activos** (CA-03.2); un equipo dado de baja libera su referencia |
| `loan_lines_loan_equipment_unique` | `loan_lines` | UNIQUE (`loan_id`, `equipment_id`) | No repetir equipo en un préstamo (CA-06.2) |
| `equipment_category_idx` | `equipment` | BTREE (`category_id`) | Filtro por categoría (CA-04.1) |
| `equipment_name_idx` | `equipment` | BTREE (`name`) | Orden y búsqueda por nombre (CA-04.1, RNF-1) |
| `loan_lines_open_idx` | `loan_lines` | BTREE (`due_at`) **WHERE `returned_at IS NULL`** | Vencidos y conteo de sin devolver (HU-09) |
| `loans_loaned_at_idx` | `loans` | BTREE (`loaned_at`) | Listado y reporte por rango (CA-08.2, HU-10) |

El índice parcial de referencia es la pieza que hace que la baja lógica y la unicidad convivan: dos equipos no pueden compartir
referencia **mientras ambos estén activos**, pero uno dado de baja ya no estorba.

## 10. Verificación (lo que el motor garantiza)

Cada afirmación de este documento es comprobable. Estas consultas y pruebas son la evidencia (Art. VI y XII):

| # | Afirmación | Cómo se comprueba |
|---|---|---|
| V-1 | Disponibles siempre entre 0 y total | Intentar `available_units := total_units + 1` o `-1` → el `CHECK` lo rechaza |
| V-2 | No existe columna de estado ni de días de retraso (Art. VII) | `\d loan_lines` y `\d loans` no listan `status` ni `days_late` |
| V-3 | Referencia única solo entre activos | Crear dos equipos activos con la misma referencia → 409; dar de baja uno y recrearla → se permite |
| V-4 | Mismo equipo no se repite en un préstamo | Insertar dos líneas con igual `(loan_id, equipment_id)` → viola `loan_lines_loan_equipment_unique` |
| V-5 | Una devolución no suma dos veces (CA-07.2) | `UPDATE ... WHERE returned_at IS NULL` sobre una línea ya devuelta afecta 0 filas |
| V-6 | Los valores congelados no siguen al catálogo (Art. VIII) | Renombrar un equipo tras prestarlo; `loan_lines.equipment_name` conserva el nombre viejo |
| V-7 | `infra` no contiene DDL (Art. V) | `grep -ri "create table" infra/` no devuelve nada |

## 11. Migraciones

**Herramienta:** migraciones de Laravel (`php artisan migrate`), en `api/database/migrations/`.
**Convención de nombre:** `AAAA_MM_DD_HHMMSS_descripcion.php` (orden cronológico, el de Laravel).
**Orden de creación:** `categories` (con semilla) → `users` → `teachers` → `equipment` → `loans` → `loan_lines`.
**Reversión:** cada migración define `down()`; `php artisan migrate:rollback` deshace el último lote. El esquema nunca se edita
a mano: un cambio es una migración nueva.

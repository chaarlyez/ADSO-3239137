# Tareas — av-equipment

Las **23 tareas** del proyecto, con su evidencia. Una tarea está **terminada** cuando su evidencia existe y se puede ejecutar,
no cuando «ya está programada» ([constitución](constitution.md), Art. XII). La columna *Evidencia* dice **qué mirar** para
comprobarla: un archivo, un comando, una prueba. Cada tarea cita las historias o reglas que cubre.

Estados: ✅ hecho · 🔨 en curso · ⏳ pendiente.

---

## A. Especificación (`docs/`)

| # | Tarea | Evidencia | Estado |
|---|---|---|---|
| T-01 | Constitución y especificación | `constitution.md`, `spec.md` (actores, 10 HU, reglas, RNF) | ✅ |
| T-02 | Modelo de datos, contrato y arquitectura | `data-model.md`, `api-contract.md`, `architecture.md` | ✅ |
| T-03 | Decisiones de arquitectura | `adr/adr-001…004` (esquema, concurrencia, baja lógica, reporte) | ✅ |
| T-04 | Plan técnico y tareas | `plan.md` (versiones, pruebas, calendario), este `tasks.md` | ✅ |

## B. Infraestructura (`infra/`)

| # | Tarea | Evidencia | Estado |
|---|---|---|---|
| T-05 | Orquestación con Docker | `infra/docker-compose.yml`: PostgreSQL 16 **vacío**, API, frontend, Nginx (RNF-5) | ✅ |
| T-06 | Configuración sin secretos | `infra/.env.example` versionado; `.env` real en `.gitignore` (Art. IX) | ✅ |
| T-07 | Guía de arranque | `infra/README.md`: `docker compose up` levanta todo con un comando | ✅ |

## C. Backend — base de datos (`api/`)

| # | Tarea | Evidencia | Estado |
|---|---|---|---|
| T-08 | Esqueleto Laravel en contenedor | `api/composer.json`, `Dockerfile`, conexión PostgreSQL; `php artisan --version` dentro del contenedor | ✅ |
| T-09 | Migraciones de las 6 tablas + semilla | `api/database/migrations/*`; `migrate` crea el esquema y siembra 5 categorías (§11 del modelo) | ✅ |
| T-10 | Invariantes en el motor | `CHECK`, FK y los índices parciales de §9 del modelo; consultas de verificación V-1…V-7 | ✅ |
| T-11 | Modelos Eloquent (infraestructura) | `api/app/Infrastructure/Persistence/*` que mapean las 6 tablas | ✅ |

## D. Backend — dominio y aplicación (`api/`)

| # | Tarea | Evidencia | Estado |
|---|---|---|---|
| T-12 | Dominio puro (entidades, enums, VOs) | `app/Domain/*` sin `Illuminate`; pruebas `Unit/*` (T-01…06 del plan) | ✅ |
| T-13 | Puertos de aplicación | `app/Application/Port/*` (interfaces pequeñas, ISP) | ✅ |
| T-14 | Préstamo (caso crítico) | `LendEquipmentService` + `LendEquipmentServiceTest`: atómico, 2 sin devolver, sin vencidos (CA-06.3…06.5) | ✅ |
| T-15 | Devolución | `ReturnLineService` + `ReturnLineServiceTest`: no suma dos veces (CA-07.2) | ✅ |
| T-16 | Catálogo, docentes, usuarios, sesión | Servicios + pruebas de aplicación (HU-02, 03, 05, 01) | ✅ |
| T-17 | Reporte de más solicitados | `MostRequestedReportService` + prueba: agrupado y congelado (HU-10) | ✅ |

## E. Backend — entrega HTTP y verificación (`api/`)

| # | Tarea | Evidencia | Estado |
|---|---|---|---|
| T-18 | Controladores y rutas | `app/Infrastructure/Http/*`, `routes/api.php` según el contrato | ✅ |
| T-19 | Seguridad y errores transversales | Middleware de token/rol (CA-01.3) y manejador global del cuerpo único (RNF-4); ningún `password` en logs (RNF-3) | ✅ |
| T-20 | Concurrencia y congelado | `ConcurrencyLastUnitTest` (RNF-2), `FrozenReportTest` (Art. VIII) | ✅ |
| T-21 | Arquitectura verificada | `deptrac.yaml` + `Architecture/*`: las flechas apuntan hacia adentro (A-1…A-3) | ✅ |

## F. Frontend, sitio y sembrador

| # | Tarea | Evidencia | Estado |
|---|---|---|---|
| T-22 | Frontend React y sembrador | `app/` React+Vite (sesión, catálogo, préstamos, devoluciones, vencidos, reporte) con su Dockerfile; `tool/seed.mjs` siembra **por la API** | ✅ |
| T-23 | Sitio público y cierre | `page/` estático de presentación; `README` raíz actualizado; PDF A11 (`Llamado-Atencion1-A11.pdf`); repaso de la sustentación | ✅ |

---

## Trazabilidad historia → tarea

| HU | Tareas |
|---|---|
| HU-01 Sesión | T-16, T-19 |
| HU-02 Auxiliares | T-16, T-18 |
| HU-03 Equipos | T-09, T-11, T-16, T-18 |
| HU-04 Buscar equipos | T-16, T-18 |
| HU-05 Docentes | T-16, T-18 |
| HU-06 Préstamo | T-14, T-18, T-20 |
| HU-07 Devolución | T-15, T-18 |
| HU-08 Ver/listar préstamos | T-12, T-18 |
| HU-09 Vencidos | T-17, T-18 |
| HU-10 Reporte | T-17, T-18, T-20 |

Al 26 nov 2026: **23 de 23 tareas** cerradas. Está completo y verificado **todo el backend**: la especificación, la
infraestructura, la base de datos, el **dominio puro**, la **capa de aplicación** (14 servicios), la **entrega HTTP**
(adaptadores Eloquent/JWT/Argon2id, proveedor de composición, controladores y rutas del contrato, middleware de token/rol y
manejador del cuerpo de error único) y la **verificación** (concurrencia de la última unidad, congelado del reporte, Deptrac y
pruebas de arquitectura). **La suite completa pasa: 99 pruebas (238 assertions), 23 archivos de prueba**, corridas contra
PostgreSQL real; **Deptrac: 0 violaciones**. El **frontend React** (`app/`) cubre las 10 historias de usuario y se verificó en
el navegador contra la API viva (login, catálogo, préstamo, devolución y reporte); el **sembrador** (`tool/seed.mjs`) carga
docentes, equipos y préstamos por la API; el **sitio público** (`page/`) presenta el sistema y el **README** raíz explica cómo
levantarlo. El proyecto está terminado según el calendario de [`plan.md`](plan.md) §4.

# Plan técnico — av-equipment

**Cómo se construye lo que la especificación describe.** La [`constitution.md`](constitution.md) fija los principios, la
[`spec.md`](spec.md) el qué, [`data-model.md`](data-model.md) el esquema, [`api-contract.md`](api-contract.md) las rutas y
[`architecture.md`](architecture.md) la forma del código. Este documento elige las **herramientas y versiones**, fija la
**estrategia de pruebas** (los 15+ archivos de prueba y qué cubre cada uno) y ordena el **trabajo por días**. Ninguna decisión
de aquí puede contradecir la constitución; si lo hiciera, manda la constitución.

---

## 1. Herramientas y versiones

Todo corre en contenedores: la máquina de desarrollo **no** tiene PHP ni Composer, los trae la imagen de `api` ([ADR-001](adr/adr-001-propiedad-del-esquema.md),
RNF-5). Las versiones se fijan (no `latest`) para que el proyecto levante igual hoy y en la sustentación.

| Parte | Herramienta | Versión | Por qué |
|---|---|---|---|
| Backend | PHP | 8.3 | Tipos, enums y `readonly` que usa el dominio puro (Art. I) |
| Backend | Laravel | 11 | Esqueleto delgado; su contenedor hace los `bind` de la composición (Art. III) |
| Dependencias PHP | Composer | 2 | Instala dentro de la imagen, no en la máquina |
| Token | `firebase/php-jwt` | 6 | Implementa el puerto `TokenIssuer` con JWT; rol y vigencia de 8 h dentro del token (CA-01.1) |
| Base de datos | PostgreSQL | 16 | Índices parciales (referencia activa, líneas abiertas) que el modelo necesita (§9 del modelo) |
| Pruebas | Pest (sobre PHPUnit) | 3 / 11 | Dominio y aplicación sin base; *feature* contra PostgreSQL real |
| Arquitectura | Deptrac | 2 | Verifica que las flechas apunten hacia adentro (Art. I–III, A-1…A-3) |
| Frontend | React + Vite | 18 / 5 | SPA que consume la API; build servido como estático |
| Frontend | Node | 22 | Construye `app/` y `page/` |
| Servidor HTTP | Nginx | 1.27 | Publica la API (php-fpm) y sirve los estáticos |
| Orquestación | Docker Compose | v2 | Un solo `docker compose up` levanta todo (RNF-5) |

El hash de contraseñas es **Argon2id**, del propio PHP (`password_hash(..., PASSWORD_ARGON2ID)`); no necesita librería y cumple
el puerto `PasswordHasher` (Art. IV, RNF-3). Ningún secreto se versiona (Art. IX): solo `.env.example`.

## 2. Estructura del backend (`api/`)

Sigue las tres capas de [`architecture.md`](architecture.md). Las carpetas **son** la frontera que Deptrac vigila:

```
api/
├─ app/
│  ├─ Domain/           # PHP puro: Equipment, Loan, LoanLine, Teacher, User, Category, enums, VOs
│  ├─ Application/
│  │  ├─ Port/          # interfaces: EquipmentRepository, LoanRepository, Clock, PasswordHasher, TokenIssuer, PhotoStorage…
│  │  └─ Service/       # un servicio por caso de uso: LendEquipmentService, ReturnLineService…
│  └─ Infrastructure/
│     ├─ Http/          # controladores, middleware de auth/rol, manejador global de errores
│     ├─ Persistence/   # modelos Eloquent y adaptadores de repositorio
│     ├─ Security/      # Argon2idHasher, JwtTokenIssuer, SystemClock
│     └─ Composition/   # PortBindingsServiceProvider (único sitio con `bind(...)`, Art. III)
├─ database/migrations/ # TODO el DDL vive aquí (Art. V): 6 tablas + semilla de categorías
├─ tests/
│  ├─ Unit/             # dominio sin base
│  ├─ Application/      # casos de uso con fakes de los puertos
│  ├─ Feature/          # HTTP contra PostgreSQL real
│  └─ Architecture/     # dependencias entre capas
├─ deptrac.yaml
└─ composer.json
```

El modelo Eloquent es **infraestructura**, no dominio: vive en `Infrastructure/Persistence`, implementa los puertos que define
`Application`, y nunca aparece en una firma de puerto (Art. II). El dominio no lo conoce.

## 3. Estrategia de pruebas (los 15+ archivos)

La prueba es la evidencia de [`tasks.md`](tasks.md) (Art. XII). Tres niveles, y un cuarto que vigila la forma:

- **Unit (dominio, sin base ni servidor)** — rápidas, prueban las invariantes puras.
- **Application (casos de uso con *fakes*)** — los puertos se sustituyen por dobles en memoria; el mismo caso corre después
  contra el adaptador real sin cambiar expectativas (Art. IV, LSP).
- **Feature (HTTP contra PostgreSQL real)** — recorren la ruta entera: middleware, controlador, servicio, base.
- **Architecture** — afirman A-1…A-4 de [`architecture.md`](architecture.md).

| # | Archivo | Nivel | Qué asegura (criterios) |
|---|---|---|---|
| 1 | `Unit/EquipmentUnitsTest` | Unit | Descuento y devolución de unidad respetan `0 ≤ disponibles ≤ total` (RN-1, V-1) |
| 2 | `Unit/EquipmentReferenceTest` | Unit | Referencia 3–40, `[A-Z0-9-]`, en mayúsculas y recortada (CA-03.2) |
| 3 | `Unit/LoanLinesInvariantTest` | Unit | 1–2 líneas, sin equipo repetido (CA-06.1, CA-06.2) |
| 4 | `Unit/LoanFreezeTest` | Unit | La línea congela nombre, referencia y categoría, y fija `due_at = loaned_at + 3 días` (CA-06.6) |
| 5 | `Unit/LoanStatusTest` | Unit | Estado calculado `open`/`overdue`/`closed` desde las líneas (CA-08.1, Art. VII) |
| 6 | `Unit/OverdueDaysTest` | Unit | Días de retraso = `floor((now - due_at)/día)` (CA-09.1) |
| 7 | `Application/LoginServiceTest` | Application | Token de 8 h con rol; credenciales inválidas sin revelar cuál falló (CA-01.1, CA-01.2) |
| 8 | `Application/CreateUserServiceTest` | Application | `username` en minúsculas y único; pedir `admin` por API → error (CA-02.2, CA-02.3) |
| 9 | `Application/CreateEquipmentServiceTest` | Application | Disponibles arrancan = total; ajuste de total no deja negativas (CA-03.1, CA-03.3) |
| 10 | `Application/CreateTeacherServiceTest` | Application | Documento único; el docente no se elimina (CA-05.1, CA-05.3) |
| 11 | `Application/LendEquipmentServiceTest` | Application | Atómico; máx. 2 sin devolver; sin vencidos para pedir; sin unidades → nada (CA-06.3…06.5) |
| 12 | `Application/ReturnLineServiceTest` | Application | Devolver una vez suma 1; devolver dos veces → conflicto, no suma dos veces (CA-07.1, CA-07.2) |
| 13 | `Application/MostRequestedReportServiceTest` | Application | Agrupa por equipo y categoría congelada; rango invertido → error (CA-10.1, CA-10.2) |
| 14 | `Feature/AuthFeatureTest` | Feature | Sin token 401; rol insuficiente 403; `/health` y login públicos (CA-01.3) |
| 15 | `Feature/EquipmentFeatureTest` | Feature | Alta, búsqueda paginada (máx. 50), baja lógica, 404 del dado de baja (HU-03, HU-04) |
| 16 | `Feature/LoanFeatureTest` | Feature | Préstamo 201 con `status`; reglas de negocio con sus códigos (HU-06) |
| 17 | `Feature/ReturnFeatureTest` | Feature | Devolución, cierre del préstamo, doble devolución 409 (HU-07) |
| 18 | `Feature/OverdueReportFeatureTest` | Feature | Vencidos ordenados; reporte solo `admin`; cuerpo del reporte (HU-09, HU-10) |
| 19 | `Feature/ConcurrencyLastUnitTest` | Feature | Dos préstamos de la última unidad a la vez: uno gana, el otro 409 (RNF-2, [ADR-002](adr/adr-002-concurrencia-y-ultima-unidad.md)) |
| 20 | `Feature/FrozenReportTest` | Feature | Renombrar el equipo tras prestarlo no cambia el reporte (Art. VIII, V-6, [ADR-004](adr/adr-004-reporte-agregado-y-congelado.md)) |
| 21 | `Feature/ErrorBodyContractTest` | Feature | Todo error usa el cuerpo único; ninguna respuesta trae `password` (RNF-3, RNF-4) |
| 22 | `Architecture/LayerDependencyTest` | Architecture | `Domain` y `Application` no dependen de `Infrastructure` ni `Illuminate` (A-1, A-2) |
| 23 | `Architecture/CompositionTest` | Architecture | No se instancia infraestructura fuera del proveedor de composición (A-3) |

Son **23 archivos de prueba** (requisito: 15+). La suite completa se ejecuta con `docker compose exec api php artisan test`;
Deptrac con `docker compose exec api vendor/bin/deptrac`.

## 4. Orden de trabajo (18 → 26 nov 2026)

Cada día cierra con commits pequeños a nombre del aprendiz, repartidos por subcarpeta (nunca todo al final).

| Día | Fecha | Entrega | Estado |
|---|---|---|---|
| D1 | 18 nov | Estructura, `constitution.md`, `spec.md` | hecho |
| D2 | 19 nov | `data-model.md`, `api-contract.md`, `architecture.md`, ADR-001…004 | hecho |
| D3 | 20 nov | `plan.md`, `tasks.md`, `infra/` (Docker, PostgreSQL vacío) | hecho |
| D4 | 21 nov | `api/`: esqueleto, migraciones (6 tablas + semilla), modelos Eloquent | hecho |
| D5 | 22 nov | Dominio, puertos y servicios de aplicación con sus pruebas | pendiente |
| D6 | 23 nov | Controladores, middleware, errores, concurrencia, reporte, sembrador `tool/` | pendiente |
| D7 | 24 nov | `app/` React (sesión, catálogo, préstamos) | pendiente |
| D8 | 25 nov | `app/` (devoluciones, vencidos, reporte) y `page/` público | pendiente |
| D9 | 26 nov | Pulido, `README`, PDF A11, repaso de la sustentación | pendiente |

## 5. Cómo se levanta todo

Desde [`../infra/`](../infra):

```bash
cp .env.example .env          # ajustar secretos (nunca se versiona el .env real)
docker compose up --build     # base vacía + API + frontend, un solo comando
docker compose exec api php artisan migrate   # crea el esquema y siembra las 5 categorías
docker compose exec api php artisan test      # las 23 pruebas
```

La base arranca **vacía** (Art. V): el esquema entero lo crean las migraciones de `api/`, no `infra/`. El sembrador de
[`../tool/`](../tool) carga datos de demostración **por la API**, nunca escribiendo en la base directamente.

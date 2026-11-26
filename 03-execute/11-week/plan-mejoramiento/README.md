Este proyecto es la solución del plan de mejoramiento del aprendiz A11, ficha 3239137, dominio av-equipment.

# av-equipment — Préstamo de equipos audiovisuales

Sistema para que un almacén de medios audiovisuales de una universidad lleve su catálogo de equipos, sus docentes y sus
préstamos, y vea qué equipos se solicitan más. Desarrollado con **SDD** (desarrollo guiado por especificación): primero los
documentos de `docs/`, después el código.

## Stack

| Parte | Tecnología |
|---|---|
| `app/` | Frontend **React** |
| `api/` | Backend **PHP + Laravel** (arquitectura hexagonal) |
| `infra/` | **PostgreSQL** + contenedores (`docker compose`) |
| `tool/` | Sembrador de datos de demostración, **por la API** |
| `page/` | Sitio público estático de presentación |
| `docs/` | La especificación (constitución, spec, plan, arquitectura, modelo de datos, contrato, tareas y ADR) |

## Documentación (leer en este orden)

1. [`docs/constitution.md`](docs/constitution.md) — principios innegociables y cómo se verifican.
2. [`docs/spec.md`](docs/spec.md) — actores, alcance, 10 historias de usuario, reglas de negocio y requisitos no funcionales.
3. [`docs/data-model.md`](docs/data-model.md) — el único sitio donde vive el modelo de datos.
4. [`docs/api-contract.md`](docs/api-contract.md) — el contrato HTTP.
5. [`docs/architecture.md`](docs/architecture.md) — capas, agregados y flujos.
6. [`docs/plan.md`](docs/plan.md) — herramientas, versiones, estrategia de pruebas (23 archivos) y calendario.
7. [`docs/tasks.md`](docs/tasks.md) — las 23 tareas con su evidencia y estado.
8. [`docs/adr/`](docs/adr/) — decisiones de arquitectura:
   [ADR-001](docs/adr/adr-001-propiedad-del-esquema.md) propiedad del esquema ·
   [ADR-002](docs/adr/adr-002-concurrencia-y-ultima-unidad.md) concurrencia y última unidad ·
   [ADR-003](docs/adr/adr-003-baja-logica.md) baja lógica ·
   [ADR-004](docs/adr/adr-004-reporte-agregado-y-congelado.md) reporte congelado.

## Cómo se levanta

Todo corre en contenedores; la máquina no necesita PHP, Composer, Node ni PostgreSQL. Desde [`infra/`](infra):

```bash
cp .env.example .env                          # configurar (sin versionar el .env real)
docker compose up --build                     # base VACÍA + API + Nginx + frontend, un solo comando
docker compose run --rm api php artisan migrate --force          # crea el esquema y siembra las 5 categorías
docker compose run --rm api php artisan app:provision-admin      # crea el administrador inicial (desde el .env)
```

Luego:

- **App (React):** <http://localhost:5173>
- **API:** <http://localhost:8080/api/health>

Para cargar datos de demostración **por la API** (docentes, equipos y préstamos de ejemplo), desde [`tool/`](tool):

```bash
node seed.mjs                                  # usa API_BASE, ADMIN_USER y ADMIN_PASS (valores por defecto del dev)
```

### Pruebas y calidad

```bash
docker compose up -d db
docker compose run --rm -v "$PWD/../api:/var/www/html" api php artisan test   # 99 pruebas, 23 archivos
docker compose run --rm -v "$PWD/../api:/var/www/html" api vendor/bin/deptrac  # 0 violaciones de capa
```

La base arranca **vacía** (Art. V): el esquema entero lo crean las migraciones de [`api/`](api); `infra/` no contiene DDL. El
sembrador de [`tool/`](tool) carga datos de demostración **por la API**, nunca escribiendo en la base. Detalle completo en
[`infra/README.md`](infra/README.md).

## Estado

Backend completo y verificado contra PostgreSQL real (**99 pruebas en 23 archivos**, Deptrac sin violaciones), frontend React
con las 10 historias de usuario y sembrador por la API. Las 23 tareas del plan están cerradas; ver [`docs/tasks.md`](docs/tasks.md).

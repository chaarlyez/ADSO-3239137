# Infraestructura — av-equipment

Levanta todo el sistema en contenedores con **un solo comando** (RNF-5). La máquina no necesita PHP, Composer, Node ni
PostgreSQL: los trae cada imagen. La base de datos arranca **vacía** — aquí no hay ni un `CREATE TABLE` (constitución,
Art. V): el esquema entero lo crean las migraciones de [`../api`](../api).

## Servicios

| Servicio | Imagen / build | Para qué |
|---|---|---|
| `db` | `postgres:16-alpine` | Motor **vacío**; solo el volumen de datos |
| `api` | build de `../api` (PHP 8.3-fpm) | Backend Laravel hexagonal |
| `web` | `nginx:1.27-alpine` | Publica la API en el puerto `8080` |
| `app` | build de `../app` (Node 22 + Vite) | Frontend React en el puerto `5173` |

## Arranque

```bash
cp .env.example .env                 # 1. configurar (ver notas abajo)
docker compose up --build            # 2. levantar base vacía + API + frontend
docker compose exec api php artisan migrate   # 3. crear el esquema y sembrar las 5 categorías
docker compose exec api php artisan test      # 4. (opcional) correr las 23 pruebas
```

- La API queda en `http://localhost:8080/api` y `GET /api/health` responde `{ "status": "ok" }`.
- El frontend queda en `http://localhost:5173`.

## Notas de `.env`

- El **`.env` real no se versiona** (Art. IX); solo `.env.example`. Copiar y poner valores propios.
- `APP_KEY` se genera con `docker compose run --rm api php artisan key:generate --show`.
- `JWT_SECRET` debe ser una cadena larga y aleatoria (firma del token, vigencia 8 h).
- `ADMIN_USERNAME` / `ADMIN_PASSWORD` provisionan el administrador inicial en el despliegue; **nadie** crea un `admin` por la
  API (spec §1, CA-02.3).

## Verificar que la base no trae esquema propio (Art. V)

```bash
grep -ri "create table" .    # no debe devolver nada (V-7)
```

Todo el DDL —tablas, `CHECK`, FK, índices parciales y semilla de categorías— vive en `../api/database/migrations`.

# API — av-equipment (Laravel hexagonal)

Backend del préstamo de equipos audiovisuales. Corre **solo en contenedor** (la máquina no tiene PHP ni Composer): la imagen
de [`Dockerfile`](Dockerfile) trae PHP 8.3, la extensión de PostgreSQL y Composer. Se levanta desde [`../infra`](../infra).

## Estructura (arquitectura hexagonal)

Las carpetas son la frontera que Deptrac vigila (ver [`../docs/architecture.md`](../docs/architecture.md)):

```
app/
├─ Domain/           # PHP puro (D5): entidades, enums, invariantes — no conoce Laravel
├─ Application/       # casos de uso y PUERTOS (D5)
└─ Infrastructure/
   └─ Persistence/Eloquent/   # modelos Eloquent: el mapeo a las 6 tablas (este día, D4)
database/migrations/  # TODO el DDL: 6 tablas + semilla de categorías (Art. V)
config/ · routes/ · bootstrap/ · public/   # esqueleto de Laravel 11
```

El modelo Eloquent es **infraestructura**, no dominio: implementa los puertos que define `Application` y nunca aparece en la
firma de un puerto (Art. I–II).

## Base de datos

Todo el esquema vive en `database/migrations/`, en orden: `categories` (con semilla de las 5 categorías) → `users` →
`teachers` → `equipment` → `loans` → `loan_lines`. Las invariantes que el motor puede imponer (CHECK de unidades, patrón de
referencia, FK, índice **parcial** de referencia activa, unicidad de línea) se declaran ahí (Art. VI). Detalle y verificación
en [`../docs/data-model.md`](../docs/data-model.md).

```bash
# desde ../infra, con los contenedores arriba
docker compose exec api php artisan migrate        # crea el esquema y siembra categorías
docker compose exec api php artisan migrate:rollback   # deshace el último lote
```

## Qué falta (calendario de docs/plan.md)

D5 dominio + puertos + servicios con pruebas · D6 controladores, errores, concurrencia, reporte · tests en `tests/`.

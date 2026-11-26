# tool — Sembrador de datos

Carga datos de demostración (docentes, equipos y préstamos) **por la API HTTP**, nunca
escribiendo en la base de datos directamente (constitución, Art. V). Así los mismos
invariantes y validaciones del backend se aplican a los datos sembrados.

## Requisitos

La API debe estar arriba (por defecto en `http://localhost:8080/api`) con su administrador
provisionado (`php artisan app:provision-admin`, o la variable de entorno del compose).

## Uso

```bash
# Con la pila de infra/ levantada y el admin del .env:
node seed.mjs

# O apuntando a otra base/credenciales:
API_BASE=http://localhost:8080/api ADMIN_USER=admin ADMIN_PASS=dev-admin-local node seed.mjs
```

Es **idempotente** ante duplicados: un `409` (documento o referencia repetidos) se trata como
«ya existía» y el sembrador continúa. Espera a que `/health` responda antes de empezar.

## Qué siembra

- 6 docentes.
- 11 equipos repartidos en las 5 categorías.
- 5 préstamos de ejemplo (respetando el tope de 2 equipos sin devolver por docente) para que el
  **reporte de más solicitados** tenga datos.

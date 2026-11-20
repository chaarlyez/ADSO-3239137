# Contrato de API — av-equipment

**El único sitio donde vive el contrato HTTP.** La forma del modelo vive en [`data-model.md`](data-model.md); aquí viven las
rutas, los códigos y los cuerpos. Base: `/api`. Todo es JSON (`Content-Type: application/json`) salvo la subida de foto
(multipart). Las fechas viajan en ISO-8601 UTC (`2026-11-19T14:30:00Z`, RN-6).

---

## 1. Autenticación

Salvo `POST /api/auth/login` y `GET /api/health`, **todo** endpoint exige `Authorization: Bearer <token>` (CA-01.3).

| Situación | Código |
|---|---|
| Sin token o token inválido/expirado | `401` |
| Token válido pero rol insuficiente | `403` |

El token vale **8 horas** (CA-01.1). El rol va dentro del token; el servidor no confía en ningún rol que venga en el cuerpo.

## 2. Cuerpo de error único (RNF-4)

**Todo** error usa exactamente esta forma. Nunca incluye `password` ni `password_hash` (Art. IX, RNF-3).

```json
{
  "error": {
    "code": "validation_error",
    "message": "La referencia debe tener entre 3 y 40 caracteres.",
    "details": { "field": "reference" }
  }
}
```

`code` es estable y en inglés; `message` es para el usuario, en español; `details` es opcional.

| HTTP | `code` típico | Cuándo |
|---|---|---|
| 400 | `bad_request` | Cuerpo mal formado |
| 401 | `unauthorized` | Falta token o es inválido |
| 403 | `forbidden` | Rol insuficiente |
| 404 | `not_found` | Recurso inexistente o dado de baja |
| 409 | `conflict` | Choque de estado (duplicado, sin unidades, ya devuelto, docente con vencidos) |
| 422 | `unprocessable_entity` | Validación de negocio (reglas, no formato) |

## 3. Paginación (listados)

Parámetros `page` (≥1, por defecto 1) y `size` (1–50, por defecto 20; **máx. 50**, CA-04.1). Respuesta envolvente:

```json
{ "data": [ ... ], "page": 1, "size": 20, "total": 137 }
```

`total` es el número de resultados sin paginar (CA-04.2).

---

## 4. Sesión

### `POST /api/auth/login` · pública
```json
{ "username": "ana", "password": "••••••" }
```
- **200** → `{ "token": "…", "role": "assistant", "expiresAt": "2026-11-19T22:30:00Z" }`
- **401** → credenciales inválidas, con un mensaje que **no** revela si falló el usuario o la clave (CA-01.2).

### `GET /api/health` · pública
- **200** → `{ "status": "ok" }`.

## 5. Usuarios — solo `admin` (HU-02)

### `POST /api/users`
```json
{ "username": "Ana ", "password": "secreto123", "role": "assistant" }
```
- **201** → `{ "id": 7, "username": "ana", "role": "assistant" }` (minúsculas y recortado, CA-02.2). **Nunca** devuelve la clave.
- **409** `conflict` → usuario repetido.
- **422** `unprocessable_entity` → pedir `role: "admin"` (CA-02.3) o datos inválidos.

## 6. Equipos (HU-03, HU-04)

### `POST /api/equipment` · `admin`
```json
{ "name": "Cámara Sony A7 III", "reference": "cam-a7-03", "categoryId": 1, "totalUnits": 4 }
```
- **201** → equipo creado; `reference` guardada `CAM-A7-03`, `availableUnits = totalUnits` (CA-03.1).
- **409** → referencia repetida entre activos (CA-03.2).
- **422** → referencia fuera de 3–40 o con caracteres no válidos; `totalUnits < 1` (CA-03.3).

### `PATCH /api/equipment/{id}` · `admin`
Actualiza nombre, referencia o total. Cambiar `totalUnits` ajusta `availableUnits` en la misma diferencia y **nunca** deja
disponibles < 0 (CA-03.3).
- **200** → equipo actualizado.
- **422** → el ajuste dejaría disponibles negativas.
- **404** → no existe o está dado de baja.

### `POST /api/equipment/{id}/photo` · `admin` · multipart
Campo `photo`, JPG o PNG, máx. **2 MB** (CA-03.4).
- **200** → `{ "photoKey": "eq/7/a1b2c3.jpg" }` (clave **opaca**; la imagen se sirve aparte).
- **422** → tipo o tamaño inválido.

### `DELETE /api/equipment/{id}` · `admin`
Baja **lógica** (CA-03.5).
- **204** → dado de baja; deja de aparecer en el catálogo.
- **409** → tiene préstamos abiertos (no se da de baja).

### `GET /api/equipment` · `admin` + `assistant`
Parámetros: `q` (texto parcial en nombre o referencia), `categoryId`, `page`, `size`. Solo **activos**, orden por nombre
(CA-04.1). Respuesta paginada (§3) con `total` (CA-04.2).

### `GET /api/equipment/{id}` · `admin` + `assistant`
- **200** → el equipo con `availableUnits`, `totalUnits`, `category`, `photoKey`.
- **404** → inexistente o dado de baja (CA-04.3).

## 7. Docentes (HU-05)

### `POST /api/teachers` · `admin` + `assistant`
```json
{ "name": "Carlos Pérez", "document": "1075..." }
```
- **201** → creado. **409** → documento repetido (CA-05.1).

### `GET /api/teachers` · `admin` + `assistant`
`q` busca en nombre o documento; paginado (CA-05.2). No hay `DELETE`: los docentes no se eliminan (CA-05.3).

## 8. Préstamos (HU-06, HU-08)

### `POST /api/loans` · `admin` + `assistant`
```json
{ "teacherId": 3, "equipmentIds": [7, 12] }
```
De 1 a 2 líneas (CA-06.1). El usuario que presta sale del token. La operación es **atómica**: descuenta 1 unidad por línea y
congela nombre, referencia y categoría (CA-06.3, CA-06.6).
- **201** → el préstamo con sus líneas, `loanedAt`, `dueAt` (= `loanedAt + 3 días`) y `status: "open"`.
- **409** `conflict` →
  - alguna línea sin unidades disponibles → **no se registra nada** (CA-06.3);
  - el docente tiene algún equipo **vencido** (CA-06.5).
- **422** `unprocessable_entity` →
  - se repite un equipo en el mismo préstamo (CA-06.2);
  - el docente ya tiene 2 equipos sin devolver; el mensaje trae el conteo actual (CA-06.4);
  - 0 o más de 2 equipos.

No existe `PUT`/`PATCH`/`DELETE` de un préstamo (CA-06.7).

### `GET /api/loans/{id}` · `admin` + `assistant`
- **200** → el préstamo, sus líneas y el `status` **calculado** (`open` | `overdue` | `closed`, CA-08.1).

### `GET /api/loans` · `admin` + `assistant`
Parámetros: `from`, `to` (rango de fechas), `status`, `teacherId`, `page`, `size`. Orden por fecha **descendente** (CA-08.2).
El estado se calcula, no se filtra por una columna (CA-08.3).

## 9. Devoluciones (HU-07)

### `POST /api/loan-lines/{id}/return` · `admin` + `assistant`
Devuelve **una línea**. Pone `returnedAt` y suma 1 a las disponibles (CA-07.1), sin superar el total (CA-07.3).
- **200** → la línea con `returnedAt`.
- **409** → la línea ya estaba devuelta; **nunca** suma dos veces (CA-07.2).

Cuando todas las líneas quedan devueltas, el préstamo pasa a `closed` (calculado, CA-07.4).

## 10. Vencidos (HU-09)

### `GET /api/overdue` · `admin` + `assistant`
Líneas sin devolver con `dueAt` anterior a ahora. Cada fila: equipo (nombre congelado), docente y **días de retraso**.
Orden: más días de retraso primero (CA-09.1, CA-09.2).

## 11. Reporte de más solicitados — solo `admin` (HU-10)

### `GET /api/reports/most-requested`
Parámetros obligatorios `from` y `to`. Una fila por **equipo y nombre de categoría congelado**, con las veces prestado, de
mayor a menor (CA-10.1).
```json
{ "data": [ { "equipmentName": "Cámara Sony A7 III", "categoryName": "Cámaras", "times": 42 } ],
  "from": "2026-11-01T00:00:00Z", "to": "2026-11-30T23:59:59Z" }
```
- **200** → filas (o lista vacía si el rango no tiene préstamos, sin error, CA-10.2).
- **422** → `to` anterior a `from` (CA-10.2).

El reporte **no** se desglosa por auxiliar ni por docente (CA-10.3) y, por leer de los valores congelados, **no cambia** aunque
luego se renombre el equipo o su categoría (CA-10.4; [ADR-004](adr/adr-004-reporte-agregado-y-congelado.md)).

---

## 12. Mapa historia → endpoint

| HU | Endpoints |
|---|---|
| HU-01 | `POST /auth/login`, `GET /health` |
| HU-02 | `POST /users` |
| HU-03 | `POST /equipment`, `PATCH /equipment/{id}`, `POST /equipment/{id}/photo`, `DELETE /equipment/{id}` |
| HU-04 | `GET /equipment`, `GET /equipment/{id}` |
| HU-05 | `POST /teachers`, `GET /teachers` |
| HU-06 | `POST /loans` |
| HU-07 | `POST /loan-lines/{id}/return` |
| HU-08 | `GET /loans/{id}`, `GET /loans` |
| HU-09 | `GET /overdue` |
| HU-10 | `GET /reports/most-requested` |

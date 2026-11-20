# Arquitectura — av-equipment

Cómo se ordena el código del backend (`api/`) y por qué. Las reglas que esto respeta están en [`constitution.md`](constitution.md);
este documento muestra la forma concreta que les da. El modelo vive en [`data-model.md`](data-model.md) y las rutas en
[`api-contract.md`](api-contract.md).

---

## 1. Las tres capas (arquitectura hexagonal)

```
┌──────────────────────────────────────────────────────────────┐
│ Infrastructure  (Laravel: controladores, Eloquent, JWT, disco)│
│   implementa los puertos · único sitio que conoce el framework │
│                           ▲                                    │
│                           │ (los adaptadores implementan)      │
│ Application   (casos de uso)   define los PUERTOS (interfaces) │
│   LendEquipmentService, ReturnLineService, …                   │
│                           ▲                                    │
│                           │ (usa)                              │
│ Domain   (PHP puro: entidades, enums, invariantes)            │
│   Equipment, Loan, LoanLine, Teacher, User, Category          │
└──────────────────────────────────────────────────────────────┘
          las dependencias apuntan SIEMPRE hacia adentro
```

- **Domain** (`api/app/Domain/`): PHP puro. Entidades, objetos de valor y enums con las invariantes. No importa `Illuminate\*`
  ni Eloquent (Art. I). Se prueba sin base ni servidor.
- **Application** (`api/app/Application/`): un servicio por caso de uso (Art. IV, SRP). Conoce el dominio y **define los
  puertos** que necesita del exterior (Art. II). No conoce Laravel.
- **Infrastructure** (`api/app/Infrastructure/`): lo único que toca Laravel. Controladores HTTP, repositorios Eloquent, reloj
  real, hash de claves, emisión de tokens, almacenamiento de fotos. **Implementa** los puertos.

La regla de oro: **las flechas apuntan hacia adentro**. El dominio no sabe que existe la aplicación; la aplicación no sabe que
existe la infraestructura. Deptrac y las pruebas de `tests/Architecture/` lo verifican (Art. I–III).

## 2. Puertos (los define quien los consume, Art. II y DIP)

Interfaces pequeñas (ISP), en `api/app/Application/Port/`:

| Puerto | Qué abstrae | Adaptador real (Infrastructure) | Fake de test |
|---|---|---|---|
| `EquipmentRepository` | Leer/guardar equipos; descuento atómico de unidad | Eloquent + PostgreSQL | en memoria |
| `LoanRepository` | Guardar préstamo + líneas en una transacción | Eloquent | en memoria |
| `TeacherRepository` | Leer/guardar docentes | Eloquent | en memoria |
| `UserRepository` | Leer/guardar usuarios | Eloquent | en memoria |
| `Clock` | El «ahora» (vencimientos, estado) | reloj del sistema (UTC) | reloj fijo |
| `PasswordHasher` | Hash y verificación de clave | Argon2id | hash trivial |
| `TokenIssuer` | Emitir/validar el token con rol y vigencia | JWT | token falso |
| `PhotoStorage` | Guardar la foto y devolver una clave opaca | disco local (luego S3, OCP) | mapa en memoria |

Cambiar el disco por S3 toca **un** adaptador y **una** línea de composición; no toca dominio ni aplicación (Art. IV, OCP).

## 3. Composición (Art. III)

Un único proveedor —`api/app/Infrastructure/Composition/PortBindingsServiceProvider.php`— hace los `bind(...)` del contenedor
de Laravel que unen cada puerto con su adaptador. Fuera de ahí **no se instancia** infraestructura. En tests se enlazan los
fakes; el mismo caso de uso corre contra el fake y contra el real sin cambiar expectativas (Art. IV, LSP).

## 4. Agregados y sus invariantes

El dominio tiene dos agregados con regla propia; el resto son entidades simples.

### Agregado `Equipment`
Guarda `totalUnits` y `availableUnits`. Invariante: `0 ≤ availableUnits ≤ totalUnits` (RN-1), repetida en el `CHECK` de la base
(Art. VI). El descuento y la devolución de unidades pasan por él.

### Agregado `Loan` (raíz) + `LoanLine`
Un préstamo nace con 1–2 líneas y es inmutable salvo por la devolución de una línea. Invariantes que impone el dominio:
- 1 a 2 líneas, sin equipos repetidos (CA-06.1, CA-06.2).
- Cada línea congela nombre, referencia y categoría, y fija `due_at = loaned_at + 3 días` (CA-06.6).
- El **estado se calcula** desde las líneas (`open`/`overdue`/`closed`), nunca se guarda (Art. VII).

Las reglas que cruzan agregados —máximo 2 sin devolver por docente (CA-06.4) y «sin vencidos para pedir» (CA-06.5)— las
coordina el servicio de aplicación `LendEquipmentService`, no una entidad suelta.

## 5. Flujo de un préstamo (el caso crítico)

`POST /api/loans` → `LoanController` → `LendEquipmentService.handle(...)`:

1. **Transacción** (una sola, por `LoanRepository`).
2. Validar: docente existe; 1–2 equipos distintos (CA-06.2); docente sin vencidos (CA-06.5); docente con < 2 sin devolver
   (CA-06.4).
3. Por cada equipo, **descuento atómico**: `UPDATE equipment SET available_units = available_units - 1 WHERE id = ? AND
   available_units > 0`. Si afecta 0 filas → sin unidades → se aborta **toda** la transacción (CA-06.3, 409).
4. Crear la cabecera y las líneas con los valores congelados y `due_at`.
5. Confirmar. Devolver 201 con `status` calculado.

La concurrencia de la última unidad (RNF-2) descansa en el paso 3: el `WHERE available_units > 0` deja que solo un prestador
gane; el otro recibe 409 ([ADR-002](adr/adr-002-concurrencia-y-ultima-unidad.md)).

## 6. Flujo de una devolución

`POST /api/loan-lines/{id}/return` → `ReturnLineService`:
1. `UPDATE loan_lines SET returned_at = now() WHERE id = ? AND returned_at IS NULL`. Si afecta 0 filas → ya estaba devuelta →
   409 (CA-07.2); **no** se suma unidad.
2. Si afectó 1 fila, `available_units += 1` en el equipo (el `CHECK` impide pasar del total, CA-07.3).
Ambos pasos, en una transacción.

## 7. Seguridad y errores transversales

- **Autenticación/rol:** un *middleware* valida el token y el rol antes del controlador (CA-01.3). El rol sale del token, no del
  cuerpo.
- **Errores:** un manejador global traduce cualquier excepción al cuerpo único de error (RNF-4, §2 del contrato). Ninguna
  respuesta ni log incluye `password` (Art. IX, RNF-3).
- **UTC:** el `Clock` entrega siempre UTC; las columnas son `timestamptz` (RN-6).

## 8. Verificación de la arquitectura (Art. XII)

| # | Afirmación | Evidencia |
|---|---|---|
| A-1 | `Domain` no depende de `Application`, `Infrastructure` ni `Illuminate` | Contrato Deptrac + prueba en `tests/Architecture/` |
| A-2 | `Application` no depende de `Infrastructure` | Contrato Deptrac + tests con fakes |
| A-3 | Infraestructura solo se instancia en la composición | Prueba de arquitectura que busca `new …Infrastructure…` fuera del proveedor |
| A-4 | El mismo caso de uso pasa con fake y con adaptador real | La suite de aplicación corre dos veces (LSP) |

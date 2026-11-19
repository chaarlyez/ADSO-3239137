# Constitución — av-equipment (React + Laravel)

Principios innegociables del proyecto. No son estilo ni preferencia: cada artículo trae **cómo se verifica**, porque un
principio que nadie puede comprobar es una intención. Un cambio que viole un artículo se rechaza sin discutir el resto.

Dominio: **préstamo de equipos audiovisuales de una universidad**. Stack: frontend **React**, backend **PHP + Laravel**,
base de datos **PostgreSQL**, todo en contenedores.

---

## Artículo I — El dominio no depende de nada

`api/app/Domain/` no importa Laravel, ni Eloquent, ni ninguna librería de terceros: solo PHP puro (clases, enums,
`DateTimeImmutable`). Nada de `Illuminate\*`, ni modelos Eloquent, ni facades.

**Por qué:** es lo único que permite probar las invariantes sin base de datos, sin servidor y sin contenedor, y cambiar de
ORM sin tocar reglas.
**Verificación:** un contrato de **Deptrac** y una prueba de arquitectura en `api/tests/Architecture/` prohíben que `Domain`
dependa de `Application`, `Infrastructure` o `Illuminate`.

## Artículo II — El núcleo declara sus puertos; el mundo los implementa

La capa de aplicación (`api/app/Application/`) solo conoce el dominio. Todo lo que necesita del exterior (repositorios, reloj,
hash de claves, almacenamiento de fotos, emisión de tokens) lo expresa como un **puerto que ella misma define** (una interfaz
PHP). Ningún tipo de framework ni de ORM aparece en la firma de un puerto.

**Verificación:** un contrato de Deptrac y una prueba en `tests/Architecture/` impiden que `Application` dependa de
`Infrastructure`. Los tests de aplicación corren con *fakes* y sin referenciar `Infrastructure`.

## Artículo III — Un único punto de composición

Un solo módulo —`api/app/Infrastructure/Composition/PortBindingsServiceProvider.php`— es donde un puerto se encuentra con su
adaptador (los `bind(...)` del contenedor de Laravel). Fuera de él no se instancia infraestructura.
**Verificación:** ninguna instanciación de una clase de `Infrastructure` fuera de ese proveedor; se comprueba con una prueba
de arquitectura.

## Artículo IV — SOLID no es decorativo

| Principio | Aplicación concreta | Verificación |
|---|---|---|
| **SRP** | Un servicio de aplicación = un caso de uso. `LendEquipmentService` presta y no hace nada más | Un servicio con dos razones para cambiar se parte |
| **OCP** | Cambiar el almacenamiento de fotos (disco → S3) no toca dominio ni aplicación | El adaptador nuevo solo añade una línea en la composición |
| **LSP** | Los *fakes* de test sustituyen al adaptador real sin cambiar expectativas | El mismo test pasa contra el *fake* y el real |
| **ISP** | Puertos pequeños: `Clock`, `PasswordHasher`, `TokenIssuer`, `PhotoStorage` | Ningún implementador deja métodos sin usar |
| **DIP** | El puerto lo define quien lo consume | Los puertos viven en el paquete de aplicación |

## Artículo V — El esquema es propiedad de las migraciones

El repositorio `infra` levanta un motor **vacío**. Todo el DDL (tablas, índices, restricciones, extensiones y semilla) vive en
las **migraciones de Laravel** (`api/database/migrations/`). Ver [ADR-001](adr/adr-001-propiedad-del-esquema.md).
**Verificación:** `infra` no contiene ningún `CREATE TABLE`.

## Artículo VI — Las invariantes que la base puede imponer, la base las impone

Una regla que solo vive en código protege a la aplicación, no a los datos. Toda invariante expresable en el motor (`CHECK`,
`UNIQUE`, FK) se declara ahí. Lo que no está aplicado se marca **pendiente** en [`data-model.md`](data-model.md); no se promete.
**Verificación:** las consultas de `data-model.md` §10 coinciden con lo que declara el documento.

## Artículo VII — Lo derivado se calcula, no se almacena

El estado de un préstamo (`open`, `overdue`, `closed`) y los días de retraso se calculan. No hay columna para ellos.
**Verificación:** `data-model.md` no lista ninguna columna `status` ni `days_late`.

## Artículo VIII — Los valores congelados no siguen al catálogo

La línea de préstamo guarda el **nombre del equipo, la referencia y la categoría** del instante del préstamo. Ningún reporte
los lee del catálogo vivo.
**Verificación:** una prueba que renombra un equipo después de prestarlo y comprueba que el reporte conserva el nombre viejo
([ADR-004](adr/adr-004-reporte-agregado-y-congelado.md)).

## Artículo IX — Ningún secreto entra al repositorio ni a un log

Ni contraseñas, ni hashes precalculados, ni la clave del token. Todo secreto viene del entorno. El `.env` real está en
`.gitignore`; solo se versiona `.env.example`.
**Verificación:** un `grep` de patrones en CI; ninguna respuesta HTTP incluye `password` ni `password_hash`.

## Artículo X — Gana el motor

Si el documento de datos y la base discrepan, el documento está roto y se corrige el documento.

## Artículo XI — Idioma

Código, columnas y rutas en inglés. Documentación y mensajes al usuario en español.

## Artículo XII — Nada se da por hecho sin evidencia

Una tarea de [`tasks.md`](tasks.md) está terminada cuando su **evidencia** existe y se puede ejecutar, no cuando «ya está
programada».

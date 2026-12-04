# Especificación — av-equipment

**Qué se construye y por qué.** Un sistema para que un almacén de medios audiovisuales de una universidad lleve su catálogo de
equipos, sus docentes y sus préstamos, y vea qué equipos se solicitan más.

Rige bajo [`constitution.md`](constitution.md). El modelo de datos vive solo en [`data-model.md`](data-model.md) y el contrato
HTTP solo en [`api-contract.md`](api-contract.md).

---

## 1. Actores

| Actor | Qué hace | Cómo se autentica |
|---|---|---|
| **Administrador** (`admin`) | Mantiene el catálogo de equipos y los docentes; da de alta auxiliares; ve todos los reportes | Usuario y contraseña → token |
| **Auxiliar** (`assistant`) | Registra préstamos y devoluciones; consulta catálogo, docentes y vencidos | Usuario y contraseña → token |
| **Docente** | Persona que pide equipos prestados. **No entra al sistema**: es un dato, no un usuario | — |

El rol `admin` lo provisiona el despliegue desde variables de entorno. **Nadie lo otorga en ejecución.**

## 2. Alcance

**Dentro:** catálogo de equipos con foto opcional, cinco categorías fijas, docentes, préstamos con varias líneas, devolución
por línea, equipos vencidos, reporte de más solicitados, inicio de sesión con roles.

**Fuera, y no se reabre:** multas y pagos, reservas, renovaciones, correo o SMS, importación masiva, préstamos entre sedes,
mantenimiento o estado físico del equipo, atributos del equipo más allá de los de §3 (sin marca, sin año, sin número de serie).

## 3. Historias de usuario y criterios de aceptación

### HU-01 · Iniciar sesión
Como usuario quiero autenticarme para operar según mi rol.
- **CA-01.1** Con credenciales válidas se recibe un token con vigencia de 8 horas.
- **CA-01.2** Con credenciales inválidas responde 401 con un mensaje que **no** dice si falló el usuario o la clave.
- **CA-01.3** Todo endpoint salvo el inicio de sesión y `/health` exige token. Sin token: 401. Rol insuficiente: 403.

### HU-02 · Dar de alta auxiliares (admin)
- **CA-02.1** El admin crea un usuario con nombre, clave y rol `assistant`.
- **CA-02.2** El nombre de usuario se guarda en minúsculas y recortado; es único. Repetido: 409.
- **CA-02.3** Pedir el rol `admin` por la API responde 422. La clave nunca se devuelve ni se registra en logs.

### HU-03 · Gestionar equipos (admin)
- **CA-03.1** Crear equipo con nombre, referencia, categoría y total de unidades. Las disponibles arrancan iguales al total.
- **CA-03.2** La referencia tiene de 3 a 40 caracteres (letras, dígitos y guion), se guarda en mayúsculas y recortada, y es
  única entre equipos activos. Repetida: 409.
- **CA-03.3** Total de unidades ≥ 1. Cambiar el total ajusta las disponibles en la misma diferencia y **nunca** deja
  disponibles < 0 (422).
- **CA-03.4** El equipo admite una foto opcional guardada como **clave opaca** (`null` sin foto, nunca cadena vacía). La
  capacidad está implementada en la capa de aplicación y de almacenamiento; la **subida por HTTP no se expone** en la API de
  esta entrega.
- **CA-03.5** Eliminar un equipo es **baja lógica**: deja de aparecer en el catálogo pero sigue en los préstamos pasados. Un
  equipo con préstamos abiertos no se da de baja (409).

### HU-04 · Buscar equipos
- **CA-04.1** Búsqueda por texto parcial en nombre o referencia, filtro por categoría, solo equipos activos, orden por nombre,
  paginada (`page`, `size`, máx. 50).
- **CA-04.2** La respuesta incluye el total de resultados.
- **CA-04.3** Consultar un equipo por id inexistente o dado de baja: 404.

### HU-05 · Gestionar docentes
- **CA-05.1** El admin y el auxiliar crean docentes con nombre y documento. El documento es único: repetido 409.
- **CA-05.2** Se lista y se busca por nombre o documento, paginado.
- **CA-05.3** Los docentes no se eliminan.

### HU-06 · Registrar un préstamo
- **CA-06.1** Un préstamo es de **un** docente, lo registra el usuario autenticado y trae de 1 a 2 líneas.
- **CA-06.2** No se repite el mismo equipo en un préstamo (422).
- **CA-06.3** Cada línea descuenta **1** unidad disponible en la misma operación. Sin unidades: 409 y **no se registra nada**.
- **CA-06.4** Un docente no puede tener más de **2 equipos sin devolver** en total (422 con el conteo actual).
- **CA-06.5** Un docente con algún equipo **vencido** no puede pedir otro (409).
- **CA-06.6** La fecha de vencimiento es `loaned_at + 3 días`. La línea congela nombre, referencia y nombre de categoría **en
  ese instante**.
- **CA-06.7** El préstamo registrado no se edita ni se borra.

### HU-07 · Registrar una devolución
- **CA-07.1** Se devuelve **una línea** a la vez. Pone `returned_at` y suma 1 a las disponibles.
- **CA-07.2** Devolver una línea ya devuelta: 409. **Nunca** suma dos veces.
- **CA-07.3** Las disponibles jamás superan el total (la base lo garantiza).
- **CA-07.4** Cuando todas las líneas están devueltas, el préstamo figura como **cerrado**.

### HU-08 · Ver un préstamo
- **CA-08.1** Consultar un préstamo por id trae sus líneas y su estado calculado (`open`, `overdue`, `closed`).
- **CA-08.2** El estado **se calcula**, no se almacena.

### HU-09 · Equipos vencidos
- **CA-09.1** Lista las líneas sin devolver con `due_at` anterior a ahora: equipo, docente, días de retraso.
- **CA-09.2** Ordenadas por más días de retraso primero. Solo `admin` y `assistant`.

### HU-10 · Reporte de equipos más solicitados
- **CA-10.1** Dado un rango de fechas, una fila por **equipo y nombre de categoría congelado**, con la cantidad de veces
  prestado, ordenado de mayor a menor.
- **CA-10.2** Fin anterior al inicio: 422. Rango sin préstamos: lista vacía, no error.
- **CA-10.3** El reporte **no** se desglosa por auxiliar ni por docente.
- **CA-10.4** Un reporte de un periodo cerrado **no cambia** aunque luego se renombre el equipo o su categoría.
- **CA-10.5** Solo `admin`.

## 4. Reglas de negocio

| # | Regla |
|---|---|
| RN-1 | Disponibles entre 0 y total, siempre. |
| RN-2 | Plazo de préstamo: 3 días. Máximo 2 equipos sin devolver por docente. |
| RN-3 | Un docente con vencidos no pide más hasta devolverlos. |
| RN-4 | Lo congelado en la línea (nombre, referencia, categoría) no sigue al catálogo. |
| RN-5 | Préstamos y devoluciones no se borran. Los equipos solo tienen baja lógica. |
| RN-6 | Las fechas son instantes UTC. Mensajes al usuario en español; código y columnas en inglés. |

## 5. Requisitos no funcionales

| # | Requisito | Cómo se mide |
|---|---|---|
| RNF-1 | La búsqueda de equipos responde en menos de 300 ms con 5 000 equipos | Prueba de carga con el sembrador de `tool` |
| RNF-2 | Dos auxiliares prestando la **última unidad** a la vez: uno gana, el otro recibe 409 | Prueba concurrente |
| RNF-3 | La contraseña nunca viaja ni se guarda en claro; nunca aparece en logs | Revisión de logs y de respuestas |
| RNF-4 | Todo error HTTP usa el mismo cuerpo (ver contrato) | Prueba de contrato |
| RNF-5 | El sistema levanta con un solo comando y la base arranca vacía | `README` de `infra` |

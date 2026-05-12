# ANÁLISIS Y MODELADO DEL SISTEMA
# LAWYER MANAGER

## Documento técnico y funcional

---

# 1. Introducción

El presente documento contiene el análisis funcional y técnico del sistema Lawyer Manager, una plataforma SaaS jurídica orientada a la gestión de clientes, procesos judiciales, tareas, términos legales y control administrativo de firmas jurídicas.

---

# 2. Arquitectura Identificada

| Componente | Tecnología |
|---|---|
| Arquitectura | Hexagonal Monolith |
| Base de Datos | PostgreSQL |
| Infraestructura | Docker |
| API | OpenAPI / Swagger |
| Frontend Probable | React + Tailwind |
| Backend Probable | NestJS |
| Modelo | Multi-tenant |

---

# 3. Módulos Identificados

- Clientes
- Contratos
- Procesos
- Consulta avanzada
- Tareas tipo Kanban
- Términos judiciales
- Conflictos de interés
- Seguridad RBAC
- Plataforma

---

# 4. Modelo de Base de Datos

El sistema se encuentra diseñado bajo una estructura modular y multi-tenant.

| Entidad | Descripción |
|---|---|
| tenants | Administración de despachos jurídicos |
| usuarios | Usuarios del sistema |
| roles | Roles y permisos |
| clientes | Clientes naturales y organizaciones |
| contratos | Contratos jurídicos |
| procesos | Expedientes judiciales |
| tareas | Gestión operativa |
| terminos | Alertas y vencimientos |
| conflictos | Control de conflictos de interés |
| auditoria | Trazabilidad de acciones |

---

# 5. Requisitos Funcionales (RF)

1. **RF-001:** El sistema debe permitir inicio de sesión seguro.
2. **RF-002:** El sistema debe administrar roles y permisos.
3. **RF-003:** El sistema debe registrar clientes.
4. **RF-004:** El sistema debe crear contratos jurídicos.
5. **RF-005:** El sistema debe administrar expedientes judiciales.
6. **RF-006:** El sistema debe permitir búsqueda avanzada de procesos.
7. **RF-007:** El sistema debe permitir crear tareas.
8. **RF-008:** El sistema debe mostrar tareas en tablero Kanban.
9. **RF-009:** El sistema debe generar alertas jurídicas.
10. **RF-010:** El sistema debe validar conflictos de interés.
11. **RF-011:** El sistema debe operar bajo arquitectura multi-tenant.
12. **RF-012:** El sistema debe registrar auditoría de acciones.

---

# 6. Requisitos No Funcionales (RNF)

13. **RNF-001:** El sistema debe utilizar PostgreSQL.
14. **RNF-002:** El sistema debe implementarse bajo arquitectura hexagonal.
15. **RNF-003:** El sistema debe ejecutarse mediante Docker.
16. **RNF-004:** El sistema debe responder consultas en menos de 3 segundos.
17. **RNF-005:** El sistema debe soportar múltiples usuarios concurrentes.
18. **RNF-006:** El sistema debe implementar autenticación segura.
19. **RNF-007:** El sistema debe exponer documentación OpenAPI.
20. **RNF-008:** El sistema debe ser responsive.
21. **RNF-009:** El sistema debe mantener aislamiento por tenant.
22. **RNF-010:** El sistema debe registrar logs y auditoría.

---

# 7. Historias de Usuario (HU)

- **HU-001:** Como administrador quiero registrar usuarios para controlar el acceso al sistema.
- **HU-002:** Como abogado quiero crear expedientes para gestionar procesos judiciales.
- **HU-003:** Como usuario quiero buscar procesos rápidamente para encontrar información.
- **HU-004:** Como abogado quiero recibir alertas de vencimiento para evitar incumplimientos.
- **HU-005:** Como administrador quiero asignar permisos para controlar funcionalidades.

---

# 8. Identificación y Clasificación de Errores

| Error Detectado | Gravedad |
|---|---|
| Falta de tildes en palabras como "Términos", "Sesión", "Versión" | Bajo |
| Mezcla de idioma español e inglés en interfaz | Medio |
| Kanban con estados vacíos y exceso de espacio | Bajo |
| Posible sobreasignación de roles administrativos | Alto |
| Ausencia de paginación funcional visible | Medio |
| Estados inconsistentes entre módulos | Medio |
| Contraste bajo en algunos elementos visuales | Bajo |
| Ausencia de módulo documental jurídico | Alto |

---

# 9. Conclusión

El sistema Lawyer Manager presenta una arquitectura moderna y escalable orientada a la gestión jurídica empresarial.

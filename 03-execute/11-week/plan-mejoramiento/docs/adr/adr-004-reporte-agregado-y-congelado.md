# ADR-004 — El reporte de más solicitados lee valores congelados en la línea

**Estado:** aceptada · **Fecha:** 2026-11-19

## Contexto
El reporte de equipos más solicitados agrupa por equipo y categoría en un rango de fechas (HU-10). Si leyera el nombre y la
categoría del **catálogo vivo**, renombrar un equipo o mover su categoría **cambiaría el pasado**: un reporte de octubre se
vería distinto en diciembre. Eso contradice CA-10.4 («un periodo cerrado no cambia») y el Artículo VIII.

## Decisión
La línea de préstamo **congela** `equipment_name`, `equipment_reference` y `category_name` en el instante del préstamo (RN-4).
El reporte agrupa por esos valores congelados, no por el catálogo:

```sql
SELECT equipment_name, category_name, COUNT(*) AS times
  FROM loan_lines l JOIN loans o ON o.id = l.loan_id
 WHERE o.loaned_at >= :from AND o.loaned_at < :to
 GROUP BY equipment_name, category_name
 ORDER BY times DESC;
```

Se agrupa por el **nombre de categoría congelado**, como pide CA-10.1; el reporte no se desglosa por auxiliar ni por docente
(CA-10.3).

## Consecuencias
- **A favor:** el reporte de un periodo cerrado es estable para siempre, pase lo que pase con el catálogo; la consulta es un
  agregado simple sin `JOIN` al equipo vivo.
- **En contra:** se duplica el nombre/categoría en cada línea (desnormalización deliberada); si un equipo se renombra, el
  reporte histórico muestra el nombre viejo —que es justo lo que se quiere—.

## Alternativas descartadas
- **Agrupar por `equipment_id` y leer el nombre actual del catálogo:** el pasado cambiaría al renombrar (viola CA-10.4).
- **Tabla de agregados precalculada:** complejidad y riesgo de desincronización innecesarios para este volumen.

## Verificación
Prestar un equipo, cerrar el periodo, **renombrar** el equipo y su categoría, y pedir el reporte del periodo viejo: conserva el
nombre y la categoría de cuando se prestó (constitución, Artículo VIII; `data-model.md` §10, V-6).

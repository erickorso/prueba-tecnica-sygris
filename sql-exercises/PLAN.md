# Plan — SQL

Cerrado. Las dos respuestas en [RESPUESTAS.md](RESPUESTAS.md). Criterios comunes: [DECISIONES.md](../DECISIONES.md).

## Qué hay que entregar

Dos respuestas por escrito, sin levantar una base de datos. Enunciado en [queries.md](queries.md).

1. Borrar duplicados de `IMPUTACION` por `Shared_id`, dejando el último registro, más el SQL. Después, errores de diseño de la tabla y cómo corregirlos.
2. Cómo optimizar la consulta de joins: qué cambiar y qué índices añadir.

## Criterios al responderlo

- SQL ejecutable junto al razonamiento, no solo la idea.
- Decir qué se considera «el último» registro y por qué (no hay columna de fecha en el enunciado).
- Índices justificados por el predicado o por el join, no una lista genérica.
## Tareas

1. **Duplicados.** Hecha en [RESPUESTAS.md](RESPUESTAS.md). El enunciado pide borrar y dejar el mayor `ID`. No se borra solo: el fallo está en generar `Shared_id`. Backup, acta y aprobación del supervisor antes de modificar o borrar. Después, la heurística de más de 8 horas lista el día; el descarte es otro lote aprobado.
2. **Diseño de `IMPUTACION`.** Hecha en el mismo archivo. Lo que impide que el `CREATE` o la unicidad sean verdad. `Shared_id` es un hash aleatorio de librería, generado una vez, más el `ID`. La unicidad del hecho es empleado + fecha + actividad.
3. **Consulta.** Hecha en [RESPUESTAS.md](RESPUESTAS.md). Se quita `DISTINCT` y `UPPER`, el `OR` pasa a `UNION ALL`, el `GROUP BY` incluye lo que se muestra y `TABLE_C` se suma antes de los joins que pueden repetirla. Los índices salen de esos `JOIN` y de los dos predicados del `WHERE`.

## Pregunta que cambiaría el DELETE

El `DELETE` del enunciado solo vuelve si una persona confirma que dos filas, ya con fecha en su columna, son la misma imputación. `Quincena` sale en un índice y no es una columna: no ordena nada. Mientras la clave la genere el código que falló, no se borra ni el mismo día.

## Pregunta que cambiaría el GROUP BY

Si `country`, `entity_name` y `description` dependen de `(TABLE_E.field_4033, TABLE_G.field_4019)`, no entran en el `GROUP BY`. Si una fila de `E` casa con varias de `G`, de `A` o de `H`, la suma hay que hacerla al grano de la fila de salida.

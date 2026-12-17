# Notas de uso de IA

## Qué se pidió

- Leer el enunciado, versionar desde el principio y dejar el proceso en commits.
- Parte 1 del gestor: tope de tareas en vuelo, informe con éxito y fallo, `concurrency` entero `>= 1`, tests sin reloj real.
- Separar archivos sin cambiar el `require` de `src/taskManager.js`.
- Parte 2: revisar `review/` , un test que reproduzca cada fallo y corregir de uno en uno.
- SQL: limpiar duplicados de `IMPUTACION` dejando el último `Shared_id`, con el SQL y el diseño de la tabla.
- Preguntas generales: el diseño del reporte PDF semanal y la migración de MySQL a MariaDB en un sistema 24/7.

## Qué salió mal y cómo se vio

- La primera extracción proponía carpetas de más (`classes`, una carpeta por clase). Se vio al mirar el árbol: las dos clases son la misma responsabilidad. Quedó `src/task/` para `Task` y `TaskManager`, y `src/report/buildReport.js` porque el informe no es una clase.
- El test heredado `respects concurrency` no contaba tareas en vuelo: `running()` devolvía siempre 0. Se vio al cerrar la revisión. El pool sí limitaba; el test no lo demostraba. Ahora falla si se quita el tope.
- En la limpieza de `IMPUTACION` la IA propuso borrar duplicados con `CREATE TABLE IMPUTACION_backup AS SELECT ...` dentro del `START TRANSACTION`, y llamó a eso backup. Lo paró Erick antes de ejecutarlo. En MySQL/MariaDB ese `CREATE` hace commit implícito: la transacción se cierra y el `DELETE` siguiente, con autocommit, queda confirmado. No hay `ROLLBACK`. La única copia estaba en la misma instancia, sin clave y en el mismo disco. Un `DELETE` mal planteado o un fallo de ese disco pierde las imputaciones. La corrección es un `mysqldump --single-transaction` de la base, comprobado que restaura, antes de tocar la tabla.
- La misma limpieza seguía borrando el resto del `Shared_id`, y después solo el mismo día con el mismo empleado y actividad. Erick lo paró: el fallo está en cómo se genera ese código, así que dos filas con el mismo `Shared_id` pueden ser dos imputaciones aunque coincidan el día. Borrar una pierde horas. Quedó un `UPDATE` que separa la clave y conserva las dos filas. El `DELETE` del enunciado solo se haría después de confirmar, fila a fila, que son la misma imputación.
- En la migración a MariaDB la IA pasaba el proxy a producción cuando cuadraban las cuentas y los checksums. No había un enlace previo de UAT o QA a ese motor. Lo marcó Erick: cambiar de motor en producción sin validar la aplicación en UAT/QA es un error, también si el destino no es MariaDB. El corte de producción queda después de que UAT ya pasó por esa base.

## Qué no se aceptó

- Prototipos en la parte 1. Clase: el contrato se lee en un sitio y el enunciado no obliga al estilo del starter.
- `Promise.all` o `Promise.allSettled` de toda la cola. Mezclan éxito y fallo, pero arrancan todas las tareas.
- `concurrency` ausente o `Infinity` como “sin límite”. Repite el fallo de partida. Sin un entero `>= 1` el constructor lanza.
- Sacar `start`, `launch` y `settle` de `runAll`. Solo viven ahí.
- Dar por backup una copia de `IMPUTACION` en la misma base. Un borrado físico sin dump previo y verificado puede dejar las horas sin forma de recuperarlas. El rollback es el dump de la base, hecho y comprobado antes.
- Borrar filas por compartir `Shared_id`, también las del mismo día. Ese código es el que falló al generarse: no prueba que sea el mismo hecho. Se conserva la fila y se separa la clave.
- Enlazar producción a MariaDB, o a otro motor, con solo un dump, la suite y los checksums. Sin UAT/QA contra esa base no se cambia el motor.

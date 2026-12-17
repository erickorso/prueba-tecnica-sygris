# Notas de uso de IA

## Qué se pidió

- Leer el enunciado, versionar desde el principio y dejar el proceso en commits.
- Parte 1 del gestor: tope de tareas en vuelo, informe con éxito y fallo, `concurrency` entero `>= 1`, tests sin reloj real.
- Separar archivos sin cambiar el `require` de `src/taskManager.js`.
- Parte 2: revisar `review/` , un test que reproduzca cada fallo y corregir de uno en uno.

## Qué salió mal y cómo se vio

- La primera extracción proponía carpetas de más (`classes`, una carpeta por clase). Se vio al mirar el árbol: las dos clases son la misma responsabilidad. Quedó `src/task/` para `Task` y `TaskManager`, y `src/report/buildReport.js` porque el informe no es una clase.
- El test heredado `respects concurrency` no contaba tareas en vuelo: `running()` devolvía siempre 0. Se vio al cerrar la revisión. El pool sí limitaba; el test no lo demostraba. Ahora falla si se quita el tope.

## Qué no se aceptó

- Prototipos en la parte 1. Clase: el contrato se lee en un sitio y el enunciado no obliga al estilo del starter.
- `Promise.all` o `Promise.allSettled` de toda la cola. Mezclan éxito y fallo, pero arrancan todas las tareas.
- `concurrency` ausente o `Infinity` como “sin límite”. Repite el fallo de partida. Sin un entero `>= 1` el constructor lanza.
- Sacar `start`, `launch` y `settle` de `runAll`. Solo viven ahí.

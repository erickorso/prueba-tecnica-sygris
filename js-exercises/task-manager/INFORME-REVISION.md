# Informe de revisión — gestor de tareas

No la aprobaría todavía. Queda abierto el `concurrency` por defecto (punto 6). Los puntos 1 a 5 están corregidos. Solo ese test de `findingsSpec.js` sigue en rojo. La suite original no se ha modificado y pasa.

## 1. El presupuesto no acota la espera — bloqueante — corregido

Al vencer el plazo el informe se resuelve. Lo que sigue en vuelo queda `late` y lo que no arrancó, `skipped`. Una resolución posterior no reabre el informe. La promesa de la tarea no se cancela.

Test: `resolves the report when the budget expires even if a task is still running`.

## 2. `run()` que no devuelve una promesa tumba la cola — bloqueante — corregido

`startTask` captura el `throw` y pasa el retorno por `Promise.resolve`. Un throw queda `failed` y la cola sigue. Un valor plano queda `completed`, con ese valor en el informe.

Tests: `records a synchronous throw as a failed task and still resolves the report`, `does not drop the report when run() returns a plain value`.

## 3. Un fallo desaparece del estado global si también hay timeout — importante — corregido

Con `continue`, un `failed` ya asentado gana al timeout: el estado queda `completed-with-failures` y `timedOut` sigue en `true`. Con `fail-fast`, el estado sigue siendo `failed`. Un rechazo que llega después de cerrar el informe no cuenta: el punto 1 ya lo dejó fuera.

Test: `keeps a task failure visible in the global status when the budget also expires`.

## 4. `formatReport` usa `async/await` — importante — corregido

El formateo del demo es síncrono. El archivo ya no tiene `async` ni `await`.

Test: `does not use async/await anywhere in the delivery`.

## 5. El reloj inyectado no gobierna `Task.run` — importante — corregido

Antes de `run()`, el gestor asigna su `setTimeoutFn` a la tarea si ella no trae uno. El `delay` de `Task` y el presupuesto usan el mismo temporizador. Un `task.run()` directo, fuera del gestor, sigue usando el `setTimeout` global.

Test: `runs the default Task on the injected clock`.

## 6. `concurrency` por defecto es `Infinity` — menor

Sin opciones, el gestor lanza toda la cola. Es el fallo del código de partida, ahora como valor por defecto documentado.

Decisión: `concurrency` obligatorio, entero `>= 1`. `Infinity` no es un tope. Es la misma regla que en la parte 1.

Test: `requires an explicit concurrency instead of launching every task`.

## Decisiones que sí mantendría

- `fail-fast` no cancela lo ya lanzado. No se puede cancelar una promesa arbitraria. Sí debe dejar de lanzar y marcar como `skipped` lo que no empezó. Eso la entrega ya lo hace cuando `concurrency` es 1.
- Un rechazo después del plazo sigue siendo `failed`, no `late`. El error importa más que la tardanza. El valor de un éxito tardío puede quedarse en `value`.
- El orden del informe es el de `add`.

## Lo que la suite original no ancla

El test `respects concurrency` no mira cuántas tareas hay en vuelo: `running()` filtra con `return false` y el mapa de estados guarda `null`. Si se quitara el tope, ese test seguiría en verde. No lo cuento como fallo del pool —el `while` sí limita cuando pasas `concurrency`—, pero no sirve como red de seguridad.

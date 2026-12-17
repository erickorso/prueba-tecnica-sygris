# Informe de revisión — gestor de tareas

Los seis puntos quedaron corregidos. `findingsSpec.js` y la suite original pasan. El test `respects concurrency` cuenta cuántas tareas han arrancado.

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

## 6. `concurrency` por defecto es `Infinity` — menor — corregido

`concurrency` es obligatorio y tiene que ser un entero `>= 1`. Sin él, con `Infinity` o con un decimal, el constructor lanza. Es la misma regla que en la parte 1. El test original que hacía `new TaskManager()` solo comprobaba la cola: ahora pasa `{ concurrency: 2 }`.

Test: `requires an explicit concurrency instead of launching every task`.

## Decisiones que sí mantendría

- `fail-fast` no cancela lo ya lanzado. No se puede cancelar una promesa arbitraria. Sí debe dejar de lanzar y marcar como `skipped` lo que no empezó. Eso la entrega ya lo hace cuando `concurrency` es 1.
- Un rechazo después del plazo sigue siendo `failed`, no `late`. El error importa más que la tardanza. El valor de un éxito tardío puede quedarse en `value`.
- El orden del informe es el de `add`.

## Recomendaciones que no apliqué

`review/src/taskManager.js` sigue siendo un solo archivo, con `Task` y `TaskManager` en prototipo. Los seis fallos se corrigieron encima de esa forma. Partirlo ahora mezclaría el diff de los bugs con un rediseño.

Si se retomara, sin cambiar el `require` de los tests:

- `class Task` y `class TaskManager`, cada una en su archivo. `review/src/taskManager.js` solo reexporta, como en la parte 1. La clase deja el contrato junto desde el principio: constructor y métodos en un bloque. Ampliarla es una subclase con `extends`. Hoy la extensión pasa por asignar funciones a `Task.prototype` y `TaskManager.prototype`, y el contrato queda repartido entre el constructor y esas asignaciones.
- `formatReport` fuera del gestor. Es el texto del demo, no la cola.
- `finish`, `maybeFinish`, `onBudgetExpired`, `launchNext`, `startTask` y `settle` pueden ser métodos de `TaskManager`. El estado (`running`, `nextIndex`, `done`) es de una pasada: no hace falta una clase pool.

Lo que falta para el 10, en la parte 1: JSDoc corto en `Task` (`constructor` y `run`) y en `TaskManager.add`. `runAll` ya lo tiene. No hay TypeScript, así que el contrato no puede quedar solo en el README.

## Lo que la suite original no anclaba

`respects concurrency` filtraba con `return false` y guardaba los estados en `null`. Seguiría en verde sin el tope. Ahora `started()` mira si `run()` ya se invocó: con `concurrency: 2` arrancan dos, la tercera entra al resolver la primera y la cuarta al resolver la segunda. Si se quita el `while`, el test falla.

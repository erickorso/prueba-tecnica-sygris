# Informe de revisión — gestor de tareas

No la aprobaría todavía. El presupuesto ya cierra el informe (punto 1) y un `run()` que lanza o no devuelve una promesa ya no tumba la cola (punto 2). Siguen abiertos el fallo que desaparece si hay timeout, el `async/await`, el reloj de `Task` y el `concurrency` por defecto. Esos tests de `review/spec/findingsSpec.js` siguen en rojo. La suite original no se ha modificado y pasa.

## 1. El presupuesto no acota la espera — bloqueante — corregido

Al vencer el plazo el informe se resuelve. Lo que sigue en vuelo queda `late` y lo que no arrancó, `skipped`. Una resolución posterior no reabre el informe. La promesa de la tarea no se cancela.

Test: `resolves the report when the budget expires even if a task is still running`.

## 2. `run()` que no devuelve una promesa tumba la cola — bloqueante — corregido

`startTask` captura el `throw` y pasa el retorno por `Promise.resolve`. Un throw queda `failed` y la cola sigue. Un valor plano queda `completed`, con ese valor en el informe.

Tests: `records a synchronous throw as a failed task and still resolves the report`, `does not drop the report when run() returns a plain value`.

## 3. Un fallo desaparece del estado global si también hay timeout — importante

Con `onError: "continue"`, si hay un `failed` y el plazo venció, la prioridad es:

1. `failed` solo si la política es `fail-fast`.
2. Si no, cualquier `timedOut`, `late` o `skipped` gana y el estado queda `timed-out`.

`counts.failed` sigue en 1, pero quien alerte por `status` no ve el fallo. En el caso reproducido, una tarea queda `failed` y la otra `late`, y el estado global es `timed-out`.

Decisión: `timedOut` se queda en su campo. Si hay fallos con `continue`, el estado no puede ser solo `timed-out`. Mantendría `completed-with-failures` y `timedOut: true`. Con `fail-fast`, `failed` está bien.

Test: `keeps a task failure visible in the global status when the budget also expires`.

## 4. `formatReport` usa `async/await` — importante

El enunciado lo prohíbe en todo el código del ejercicio, también en el que se revisa. `formatReport` no está en el camino de `runAll`; solo lo usa el demo. Aun así viaja en el archivo que se subiría.

Decisión: formatear en síncrono. El `await Promise.resolve()` no aporta en un informe que ya está en memoria.

Test: `does not use async/await anywhere in the delivery`.

## 5. El reloj inyectado no gobierna `Task.run` — importante

`setTimeoutFn` / `nowFn` solo los usa el presupuesto. `Task.run` llama al `setTimeout` global. Una `Task` con `delay` no se puede probar sin reloj real, y un reloj falso no adelanta su espera. El presupuesto y la tarea pueden vivir en dos tiempos distintos.

Decisión: la tarea y el presupuesto comparten el mismo temporizador. Si no, el seam de tests no cubre el camino por defecto.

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

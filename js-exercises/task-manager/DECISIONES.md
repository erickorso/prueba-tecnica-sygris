# Decisiones — gestor de tareas, parte 1

La solución y estas decisiones, juntas: [SOLUCION.md](SOLUCION.md).

## Concurrencia

`concurrency` es un entero `>= 1` obligatorio. No hay techo propio: el límite lo pone quien construye el gestor. `1.5`, `0` o un string lanzan en el constructor, porque un hueco a medias no es un número de tareas en vuelo.

Si la cola es más larga que el tope, el resto espera. El hueco se reutiliza cuando una tarea termina, no al acabar el lote entero. `Infinity` no se acepta: apagaría el pool.

## Fallos

`runAll` no rechaza si una tarea falla. El informe es el canal. Si rechazara, un fallo taparía al resto.

- Estado global: `completed` o `completed-with-failures`.
- Por tarea: `completed` o `failed`. En el fallo, `error` es el mensaje.
- `add` lanza si la tarea no tiene `run()`. Eso no es un fallo de ejecución: no llega a encolarse.
- Un `throw` síncrono cuenta como `failed` y la cola sigue.
- No hay `fail-fast` en esta parte. Esa política está en `review/`.

## Orden y alcance de una pasada

El informe sigue el orden de `add`, no el orden en que terminan. `runAll` copia la cola al empezar: un `add` durante la pasada queda para la siguiente.

Cola vacía: `{ status: "completed", tasks: [] }`. Sin `name`, el informe usa `task-0`.

## Forma

`src/taskManager.js` solo reexporta. `Task` y `TaskManager` viven en `src/task/`. `buildReport` queda en `src/report/` porque no es una clase. `start`, `launch` y `settle` siguen dentro de `runAll`. El pool no usa `Promise.all` ni `Promise.allSettled` de toda la cola: eso arrancaría todas las tareas. Cada `run()` se lanza solo cuando hay hueco.

## Pregunta que cambiaría la solución

¿`concurrency` ausente debería significar "sin límite"? Si fuera así, no habría tope y se repetiría el código de partida. Se rechazó: sin un entero `>= 1` el constructor lanza.

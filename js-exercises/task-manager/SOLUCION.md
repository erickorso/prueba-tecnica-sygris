# Solución — gestor de tareas (parte 1)

Cola que ejecuta tareas asíncronas con un máximo de ejecuciones en vuelo y devuelve un informe. Una tarea que falla no tumba al resto. Los tests no esperan el reloj real.

El punto de entrada que exigen los tests sigue siendo `src/taskManager.js`.

## Estructura

```
src/taskManager.js          reexporta Task y TaskManager; demo solo con node
src/task/Task.js            unidad de trabajo (nombre, delay, run)
src/task/TaskManager.js     cola, validación y pool
src/report/buildReport.js   arma el informe
spec/taskManagerSpec.js     10 tests, sin reloj real
```

`Task` y `TaskManager` comparten `src/task/` porque son el mismo dominio. `buildReport` está aparte: no es una clase y la forma del informe puede cambiar sin tocar el pool. `start`, `launch` y `settle` se quedan dentro de `runAll`: comparten el contador de huecos.

## Contrato

```js
const manager = new TaskManager({ concurrency: 2 });
manager.add(task);
manager.runAll().then((report) => report);
```

Sin `async/await` en el código. `runAll` devuelve una promesa.

`task` tiene que ser un objeto con `run()`. Si falta, `add` lanza `add(task) requires a task with a run() method` y no la encola. Un fallo de ejecución —`throw` o promesa rechazada— no se rechaza en `add`: entra en el informe como `failed`. `Task` es la implementación de partida: resuelve con su `name` tras `delay` milisegundos.

`concurrency` es un entero `>= 1`. Si falta, es `0`, `1.5`, un string o `Infinity`, el constructor lanza. No hay un techo interno.

## Cómo corre la cola

1. `runAll` copia la cola. Lo que se añada durante esa pasada no entra.
2. Arranca `run()` hasta llenar `concurrency` huecos. El arranque es síncrono: el hueco se ocupa en el momento.
3. Cuando una termina, bien o mal, el hueco lo toma la siguiente. No se espera a que acabe el lote entero.
4. Un `throw` dentro de `run()` se convierte en fallo y la cola sigue.
5. Con cero en vuelo y nada pendiente, la promesa resuelve el informe.

No se usa `Promise.all` ni `Promise.allSettled` sobre toda la cola. Esas dos arrancarían todas las tareas antes de poder limitarlas.

## Informe

El orden es el de `add`, no el de finalización.

```js
{
  status: "completed" | "completed-with-failures",
  tasks: [
    { name: "A", status: "completed" },
    { name: "B", status: "failed", error: "boom" }
  ]
}
```

Cola vacía: `{ status: "completed", tasks: [] }`. Sin `name`, se usa `task-0`. `runAll` no rechaza por un fallo de tarea.

## Decisiones

| Tema | Decisión | Por qué |
|---|---|---|
| Tope | Entero `>= 1`, obligatorio, sin máximo propio | El límite lo pone quien crea el gestor. Un decimal no es un número de huecos. `Infinity` desactivaría el pool. |
| Lote más largo que el tope | Espera en la misma pasada | No se rechaza ni se parte en otro `runAll`. El hueco se reutiliza al terminar una tarea. |
| Fallo | Se continúa | El enunciado pide ver en el mismo informe una tarea bien y otra mal. `fail-fast` es de `review/`. |
| `runAll` | Siempre resuelve | Si rechazara, un fallo taparía el resto del informe. |
| Orden | El de `add` | El resultado se guarda por índice. |
| `add` inválido | Lanza si no hay `run()` | Un objeto sin `run` no es una tarea. Encolarlo solo retrasaba el fallo al pool y lo disfrazaba de resultado. |
| `add` durante `runAll` | Queda para la siguiente pasada | La copia de la cola evita que el informe cambie a mitad de la ejecución. |
| Clases | `class`, no `prototype` | El `prototype` era el archivo de partida. El contrato (`new TaskManager`) no cambia. |
| Carpetas | `src/task/` y `src/report/` | Una carpeta `classes` no aporta: solo hay un dominio. En Windows una carpeta `taskManager` no puede convivir con `taskManager.js`. |
| Tests | Tareas que el test resuelve a mano | El enunciado prohíbe esperar el reloj real. |

## Pregunta que cambiaría la solución

¿`concurrency` ausente debería significar "sin límite"? Si la respuesta fuera sí, el constructor usaría `Infinity` y el pool dejaría de tener tope: volvería el comportamiento de partida, que lanzaba todas las tareas a la vez. La decisión actual es la contraria: ausencia, `0`, decimal, string o `Infinity` lanzan `concurrency must be an integer >= 1`.

## Fuera de esta parte

Presupuesto de tiempo, política `fail-fast` y la revisión de `review/`.

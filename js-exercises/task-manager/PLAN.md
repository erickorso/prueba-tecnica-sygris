# Plan — gestor de tareas (JS)

Parte 1 implementada. Parte 2 revisada y corregida en [INFORME-REVISION.md](INFORME-REVISION.md). Criterios comunes: [DECISIONES.md](../../DECISIONES.md).

Al cerrar la parte 1, las asunciones pasan a `DECISIONES.md` en esta carpeta. La parte 2 cierra en `INFORME-REVISION.md` más un test por problema en `review/spec/`.

## Qué hay que entregar

Un gestor que ejecuta una cola con un máximo de tareas a la vez y devuelve un informe. Después, revisión de senior de `review/` antes de producción.

Restricciones del enunciado, no negociables:

- Solo Promesas. Sin `async/await`. Sin librerías en la lógica. Jasmine solo en tests.
- API fija: `new TaskManager({ concurrency })`, `add(task)`, `runAll()` → promesa de informe.
- El informe tiene un estado global y, por tarea, al menos `name` y `status`. Éxito y fallo se distinguen.
- Tests en `spec/`, `pnpm test`, sin esperar el reloj real.
- Los nombres exportados siguen siendo `Task` y `TaskManager` desde `src/taskManager.js`. El `spec` de partida ya hace `require` de ese archivo.

## Dónde vive el código

El enunciado fija el require en `src/taskManager.js`. Ese archivo solo reexporta y lanza el demo si se ejecuta con `node`.

- `src/task/Task.js` y `src/task/TaskManager.js`: las dos clases del dominio. `start`, `launch` y `settle` se quedan dentro de `runAll`.
- `src/report/buildReport.js`: la forma del informe. No es una clase.

En Windows no cabe una carpeta `taskManager` al lado de `taskManager.js`.

No se importa nada de `review/` ni al revés. El reloj falso de la parte 2 no se reutiliza. Si la parte 1 necesita uno, vive en `spec/support/`, que es test, no producción.

SOLID aplicado aquí:

- **S.** `Task` ejecuta. `TaskManager` limita y recoge el informe. El informe no se arma dentro de `Task`.
- **O.** El estado de cada tarea se escribe en un solo sitio (`settle`). Añadir un estado nuevo no obliga a tocar el pool.
- **L.** Vale cualquier objeto con `run()` que devuelva una promesa. `Task` es la implementación de partida, no la única.
- **I.** El manager no exige `delay` ni `name` para correr. `name` solo hace falta para el informe.
- **D.** El temporizador de `Task` se inyecta (`setTimeoutFn`). Los tests del pool no usan tiempo: resuelven ellos la promesa.

## Fuera de alcance en la parte 1

Presupuesto de tiempo, `fail-fast` y la forma larga del informe de `review/`. Eso es la entrega que hay que juzgar, no el núcleo.

## Parte 1 — orden

1. **Contrato.** Exportar `Task` y `TaskManager`. `runAll` devuelve siempre una promesa, también con la cola vacía. `concurrency` ausente o menor que 1 es un error explícito. Quitar el demo del camino del `require`.
2. **Arreglar `Task.run`.** El `setTimeout` pierde el `this` y solo sabe resolver. Tiene que devolver una promesa que resuelva con el nombre o rechace si el trabajo falla. Sin `console.log` en la librería.
3. **Concurrencia.** No superar `concurrency` tareas en vuelo. La siguiente arranca cuando una termina. `concurrency: 1` es secuencial. Si hay menos tareas que huecos, corren todas.
4. **Informe.** Misma longitud y el mismo orden que `add`, aunque terminen al revés. Una tarea que cumple y otra que rechaza en la misma pasada quedan distinguidas. `runAll` no rechaza por un fallo de tarea: el informe es el canal. Si rechazara, un fallo taparía el resto.
5. **Tests.** Los dos que ya vienen siguen pasando. Los nuevos usan una tarea cuya promesa resolvemos a mano, y cuentan el máximo en vuelo. Cero `setTimeout` real y cero esperas de cientos de milisegundos.
6. **`DECISIONES.md`.** Solo asunciones que el enunciado deja abiertas, la alternativa descartada y como mucho tres preguntas. Si la respuesta cambiara el código, decir en qué.

### Informe que vamos a usar

```js
{
  status: "completed" | "completed-with-failures",
  tasks: [{ name, status: "completed" | "failed", error?: string }]
}
```

`completed` si ninguna falló. `completed-with-failures` si alguna rechazó o lanzó en síncrono. El mensaje queda en `error`. No añadimos tiempos ni contadores: la parte 1 no tiene presupuesto y el enunciado no los pide.

### Asunciones que hay que dejar escritas

- Por defecto se continúa tras un fallo. Parar el resto es la política de la parte 2.
- `add` durante un `runAll` no entra en esa pasada. Entra en la siguiente. Evita que la cola cambie mientras se cuenta el informe.
- Cola vacía: `{ status: "completed", tasks: [] }`.
- Sin `name`, el informe usa el índice (`task-0`).
- `concurrency` por defecto no existe: hay que pasarlo. El constructor de partida no lo recibe y por eso lanza todo.

### Tres preguntas, no más

- ¿El estado global debe ser un string fijo o basta con distinguir éxito y fallo por tarea?
- ¿Una tarea añadida con `runAll` ya en marcha entra en esa pasada?
- ¿`runAll` debe rechazar si alguna tarea falla, o el fallo solo vive en el informe?

Si no las respondemos por fuera, el código sigue las asunciones de arriba.

## Parte 2 — cómo se revisa

No se reescribe `review/src` para dejarlo «más SOLID». Se lee, se ejecuta su suite y se buscan fallos que esa suite no cubre. Cada problema entra en `INFORME-REVISION.md` con gravedad (`bloqueante`, `importante`, `menor`), impacto en producción y la decisión que tomaríamos. Sin un test nuevo en `review/spec/`, no se reporta.

Ejes comprobados. El veredicto está en [INFORME-REVISION.md](INFORME-REVISION.md):

- ¿Todo el archivo cumple la prohibición de `async/await`, incluido el helper del demo?
- ¿`Task.run` encadena la promesa de `work()` o la trata como valor resuelto? Un rechazo asíncrono y un throw síncrono no tienen por qué comportarse igual.
- Con el presupuesto agotado, ¿qué estado gana: `failed`, `late` o `skipped`?
- `fail-fast`: ¿deja terminar lo ya lanzado y marca como `skipped` solo lo no empezado?
- Si hay fallos y timeout en la misma pasada, ¿el estado global cuál de los dos cuenta?
- ¿`counts` ignora algún estado que el informe aún puede tener al cerrar (`pending`, `running`)?
- El reloj inyectado y las promesas ya creadas, ¿pueden cerrar el informe antes de tiempo o dejarlo colgado?
- `concurrency` y `timeBudgetMs` inválidos: ¿fallan al construir o a mitad de la cola?

## Para un 10

- Un test cae si se borra el tope de concurrencia. No basta con mirar que «algo» terminó.
- Un test con dos tareas, una que cumple y otra que rechaza, en un solo `runAll`, y el informe en el orden de `add`.
- Un test de `concurrency: 1` que demuestra que la segunda no ha llamado a `run` hasta que la primera termina.
- Throw síncrono y promesa rechazada acaban los dos en `failed`.
- JSDoc corto en `Task`, `add` y `runAll`. No hay TypeScript y el contrato no puede quedar solo en el README.
- La suite de `review/` que ya está en verde no se toca para hacerla pasar. Los tests nuevos nombran la regla que falta.
- Commits que se puedan leer en orden. Propuesta:

  1. `test: fija el contrato del gestor y la concurrencia`
  2. `feat: limita la cola y devuelve el informe`
  3. `docs: decisiones de la parte 1`
  4. `test: evidencia los fallos de la entrega a revisar`
  5. `docs: informe de revisión`

## Hecho cuando

- `pnpm test` en la raíz del ejercicio y en `review/` pasa.
- `DECISIONES.md` e `INFORME-REVISION.md` existen y cada problema de la revisión tiene su test.
- Ningún test espera tiempo real.

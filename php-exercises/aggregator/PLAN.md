# Plan — agregador (PHP)

Parte 1 cerrada. Cada entrada inválida lanza `TypeError` y tiene test. Qué cambió y por qué: [CAMBIOS.md](CAMBIOS.md). La revisión de `review/` no está abierta. Criterios comunes: [DECISIONES.md](../../DECISIONES.md).

## Qué hay que entregar

Consolidar un árbol en un solo valor (`Aggregator::aggregate`) y después revisar `review/` como senior.

- Parte 1: el caso del enunciado da 29. Modos `sum`, `count`, `max` y `concat`. El recuento ignora vacíos. La concatenación no repite y conserva el orden de aparición. Un ciclo no cuelga el proceso y queda registrado, participe o no esa rama en el resultado.
- Tests en `test/` con PHPUnit. `DECISIONES.md` con asunciones.
- Parte 2: `INFORME-REVISION.md` y un test por problema en `review/test/`. La suite en verde no aprueba la entrega.
- Sin librerías en la lógica de consolidación. Punto de entrada estable: `Aggregator::aggregate($node)`.

## Criterios al implementarlo

- `declare(strict_types=1)`, como ya hace la entrega a revisar y los tests.
- Una clase por responsabilidad. El recorrido del árbol, la herencia de `include`/`mode` y la reducción final no van en el mismo método si eso impide testearlos.
- No se comparte código con `review/`.

## Tareas

Cada una cierra con su test y un commit. Los dos tests que ya vienen siguen en verde. El modo por subárbol no entra aquí: es la parte 2.

1. **El 29.** Hecha. `include` explícito manda. Si falta, se hereda. El caso del enunciado da 29.
2. **Herencia suelta.** Hecha. Un hijo sin `include` bajo un padre con `include: false` no entra. Un hijo con `include: true` bajo ese mismo padre sí entra.
3. **Decisión del ciclo.** Hecha. `aggregate` sigue devolviendo el valor. `Aggregator::cycles()` devuelve los nodos del último recorrido, también si la rama no participa.
4. **No colgar.** Hecha. Un nodo que apunta a un ancestro termina. El test no entra en un bucle.
5. **Registro.** Hecha. Ese ciclo queda anotado aunque la rama tenga `include: false`.
6. **`count`.** Hecha. Cuenta valores presentes. `null`, ausencia y `''` no cuentan. El `0` sí. El modo es el de la raíz.
7. **`max`.** Hecha. Se queda con el mayor de lo que participa. Sin valores, el resultado es 0.
8. **`concat`.** Hecha. Sin repetir. El orden es el de la primera aparición. `1` y `'1'` son el mismo trozo. Sin valores, el resultado es `''`.
9. **`DECISIONES.md`.** Hecha. Errores, ciclos y modos quedan escritos. El modo de un hijo no manda en esta parte.

La parte 2 se abre al cerrar estas nueve: un problema de `review/`, un test, un commit.

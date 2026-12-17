# Plan — agregador (PHP)

Pendiente de desglose. Se abre al cerrar el JS. Criterios comunes: [DECISIONES.md](../../DECISIONES.md).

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
- El desglose en pasos (contrato, ciclo, cuatro modos, tests, revisión) se escribe aquí antes de tocar `src/`.

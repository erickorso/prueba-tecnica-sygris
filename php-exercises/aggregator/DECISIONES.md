# Decisiones — agregador, parte 1

## Errores

Si el dato no cumple el tipo, PHP lanza un `TypeError` y la llamada se corta. No hay objeto de recomendaciones ni un resultado parcial con avisos.

`declare(strict_types=1)` y el tipo de `aggregate(stdClass $node): int|float|string` cubren la puerta. En `sum` y en `max`, un operando que no es un número lanza. `concat` no pasa por esa suma: convierte cada valor a texto.

| Entrada | Qué pasa |
|---|---|
| `aggregate("x")` o `null` | `TypeError`: el argumento tiene que ser `stdClass`. |
| Sin `items`, o `items: null` | Sigue. Lista vacía. Un nodo con `value: 5` devuelve 5. |
| `include` que no es bool (`1`, `"true"`) | `TypeError`. Solo `true` incluye y solo `false` excluye. |
| `items` que no es una lista (texto, objeto) | `TypeError`. |
| Un hijo que es un array u otro objeto | `TypeError`. Un hijo es un nodo o un valor. |
| `null` en `items` | Ausencia. No entra y no lanza. |
| `value` no numérico en `sum` o `max` | `TypeError`. Un entero o un decimal sí entran: `1.5 + 1` es `2.5`. |
| `mode` distinto de `sum`, `count`, `max` o `concat` | `TypeError`. Si no hay `mode`, es `sum`. |

No hay resultado a medias ni un aviso que la llamada ignore. Cada caso de esta tabla tiene un test.

## Ciclos

`aggregate($node)` sigue devolviendo el valor consolidado. Los tests del 29 y del 4 dependen de eso. El registro no va dentro de ese retorno, ni como propiedad del nodo: el test de partida comprueba que la entrada no se muta.

Cada llamada vacía el registro y lo vuelve a llenar. Se lee con `Aggregator::cycles(): array`. Cada elemento es el `stdClass` en el que el recorrido se encontró un nodo que ya estaba en la rama actual. Un contador no dice cuál fue. El ciclo se anota también cuando esa rama tiene `include: false`.

## Modos

El modo se lee solo en la raíz. Si no hay `mode`, es `sum`. El `mode` de un hijo no cambia la pasada: el modo por subárbol es la parte 2.

El recorrido junta los valores que participan, en este orden: el `value` del nodo y después sus `items`. El modo se aplica al final.

- `count`. Cuenta lo presente. `null`, la ausencia y `''` no cuentan. El `0` sí. No se usa `empty()`: también tiraría el `0` y el `'0'`.
- `max`. El mayor de esos valores. El primero puede ser negativo, así que no se parte de `0`. Sin valores, el resultado es `0`.
- `concat`. Texto, sin repetir, en el orden de aparición. `1` y `'1'` son el mismo trozo. Sin valores, el resultado es `''`.
- `sum`. Suma los valores que participan. El caso del enunciado da 29.

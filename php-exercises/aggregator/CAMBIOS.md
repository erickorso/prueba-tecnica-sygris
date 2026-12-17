# Cambios — agregador, parte 1

El punto de partida solo sabía sumar, y lo hacía mal: un nodo con `include: false` bajo un padre incluido seguía sumando. No había modos, ni ciclos, ni un contrato de errores. La revisión de `review/` está al final.

## Include

Se cambió la condición `include === true || $inherited`. Ahora, si el nodo trae `include`, tiene que ser bool y ese valor manda. Si no lo trae, hereda al padre.

Por qué: el caso del enunciado es 29 (`1 + 2 + 5 + 6 + 7 + 8`). Con la condición vieja el 3 y el 4 entraban y salía 36. Un `include: 1` ya no se interpreta como exclusión silenciosa: lanza `TypeError`.

La firma pública quedó en `aggregate($node)`. El flag heredado pasó a un método privado para que el recorrido no sea parte del contrato.

## Recorrido y modos

El recorrido ya no acumula la suma. Junta los valores que participan y el modo se aplica al final. El orden es el `value` del nodo y después sus `items`.

Por qué: `max` no puede partir de 0, o un máximo negativo se pierde. `concat` necesita el orden de aparición. Separar el recorrido del modo deja `sum`, `count`, `max` y `concat` en un método cada uno.

El modo se lee solo en la raíz. Si falta, es `sum`. El de un hijo se ignora: el modo por subárbol es la parte 2.

- `sum`. Suma. Acepta enteros y decimales: `1.5 + 1` es `2.5`.
- `count`. Cuenta lo presente. `null`, la ausencia y `''` no cuentan. El `0` sí. No se usa `empty()`, porque también tiraría el `0`.
- `max`. El mayor. Sin valores, `0`.
- `concat`. Texto, sin repetir, en orden de aparición. `1` y `'1'` son el mismo trozo. Sin valores, `''`.

`aggregate` devuelve `int|float|string` porque la concatenación no es un número y un precio puede tener decimales.

## Ciclos

Si el nodo ya está en la rama actual, el recorrido vuelve sin volver a tomarlo y lo anota. Al salir de la rama se saca, para no confundir un ciclo con otro camino. Se lee con `Aggregator::cycles()`. Cada `aggregate` vacía la lista.

Por qué: una referencia hacia arriba no puede colgar el proceso, y el enunciado pide constancia de cada ciclo aunque esa rama tenga `include: false`. No va dentro del retorno: los tests del 29 y del 4 esperan el valor. No va en el nodo: el test de partida comprueba que la entrada no cambia.

## Errores

Lo inválido lanza `TypeError` y la llamada se corta. No hay resultado a medias.

| Entrada | Qué pasa |
|---|---|
| Argumento que no es `stdClass` | `TypeError` del tipo de `aggregate`. |
| Sin `items`, o `items: null` | Lista vacía. |
| `include` que no es bool | `TypeError`. |
| `items` que no es una lista | `TypeError`. |
| Hijo array u otro objeto | `TypeError`. |
| `null` en `items` | Ausencia. No entra y no lanza. |
| Valor no numérico en `sum` o `max` | `TypeError`. |
| `mode` desconocido | `TypeError`. |

Por qué: un `include: 1` o un `items` de texto devolvían 0, o un warning, y parecían una suma válida. Cada fila de la tabla tiene un test.

## Revisión

`review/` prometía un modo por subárbol y no lo aplicaba: resolvía el `mode` de cada nodo y plegaba todo con el de la raíz. Un `max` de 7 y 1 bajo una suma de 10 daba 18.

Ahora ese hijo se reduce primero y aporta un solo valor. El caso da 17. Si el hijo no declara modo, hereda y sus valores suben como antes.

También: `count` usaba `empty()` y se comía el `0`. Y un ciclo solo se anotaba si la rama heredaba `include: true`. Las dos quedan alineadas con el enunciado. Un `mode` inválido sigue heredando el del padre: es una recomendación, no un fallo. El detalle está en [INFORME-REVISION.md](INFORME-REVISION.md).

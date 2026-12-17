# Decisiones — agregador, parte 1

## Errores

Si el dato no cumple el tipo, PHP lanza un `TypeError` y la llamada se corta. No hay objeto de recomendaciones ni un resultado parcial con avisos.

`declare(strict_types=1)` y el tipo de `aggregate(stdClass $node): int` cubren la puerta. Dentro de la suma, un operando que no se puede sumar también lanza.

| Entrada | Qué pasa |
|---|---|
| `aggregate("x")` o `null` | `TypeError`: el argumento tiene que ser `stdClass`. |
| Sin `items` | Sigue. Los trata como lista vacía. Un nodo con `value: 5` devuelve 5. |
| `value: "abc"` o un hijo que es un array | `TypeError` al sumar: `int + string` o `int + array`. |
| `include: 1` | No lanza. Solo `true` incluye, así que ese nodo queda fuera y el resultado es 0. |
| `items` como texto | No lanza. `foreach` emite un warning y la suma devuelve 0. |

Los dos últimos no rompen la llamada. Quedan así en esta tarea: el enunciado no pide validar la forma del árbol más allá del tipo de la raíz.

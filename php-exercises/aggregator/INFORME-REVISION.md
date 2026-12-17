# Informe de revisión — agregador

Tres fallos. La suite original seguía en verde porque no los distinguía. Quedaron corregidos en `review/src/Aggregator.php`.

## 1. El modo del subárbol no se aplica — bloqueante — corregido

`collect` resolvía el `mode` de cada nodo y no lo usaba. Todo el árbol se plegaba con el modo de la raíz. Un `max` con 7 y 1 bajo una suma de 10 daba 18.

Ahora un hijo que declara modo se reduce primero y aporta ese único valor. El caso anterior da 17. Si el hijo no declara modo, hereda y sus valores siguen subiendo, como ya cubría la suite original.

Test: `testASubtreeModeReducesBeforeTheParent`.

## 2. `count` tira el cero — importante — corregido

El comentario dice que se saltan `null` y `''`. El código usaba `empty()`, que también salta `0`, `false` y `'0'`.

Test: `testCountKeepsZero`.

## 3. Un ciclo excluido no se anota — importante — corregido

El ciclo solo sumaba si la rama heredaba `include: true`. El enunciado pide constancia aunque esa rama no participe.

Test: `testACycleOnAnExcludedBranchIsRecorded`.

## Recomendación que no apliqué

Un `mode` que no es `sum`, `count`, `max` ni `concat` hereda el del padre. La entrega lo deja escrito así. El enunciado no pide que lance. En la parte 1 sí lanza, porque ahí el contrato es nuestro. Aquí cambiarlo sería otra política, no un fallo. Si se retomara, un modo inválido lanzaría `TypeError` en vez de seguir con el del padre.

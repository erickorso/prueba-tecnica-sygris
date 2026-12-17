# Plan — debug

Cerrado. La causa y el trozo están en [RESPUESTAS.md](RESPUESTAS.md). Criterios comunes: [DECISIONES.md](../DECISIONES.md).

## Qué hay que entregar

La causa del fallo, por escrito. No hay que implementar la solución. Si la raíz no cierra, se entrega el razonamiento hasta donde llegue. Enunciado en [README.md](README.md).

`UpPerimeters` agrega hijos hacia arriba y al cliente le funciona. `UpBoth` agrega a la vez por periodos y por perímetros, y falla. El periodo, el modo árbol-o-tags y la fórmula del indicador no son el sitio donde mirar primero: el enunciado los descarta.

## Criterios al analizarlo

- Seguir la diferencia entre las dos estrategias, no reescribir el motor.
- Separar hecho leído en el código de hipótesis.
- Cerrar con la causa, el síntoma que produciría y qué comprobaríamos para falsarla.
- El recorrido concreto se escribe aquí antes de dar la respuesta por cerrada.

## Tareas

El enunciado no pide código. Se corrige porque el corte deja fuera un eje.

1. **Los dos ejes.** Hecha. En modo `default`, las dos prioridades juntan perímetros, periodos y el cruce. Ya no devuelven el primero que tiene dato. Last/avg sigue su rama.
2. **El `sum()` del cruce.** Hecha. Los dos reductores juntan con `__combine_partials`: números se suman, textos se concatenan.

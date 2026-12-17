# Plan — debug

Pendiente de desglose. Se abre al llegar a este ejercicio. Criterios comunes: [DECISIONES.md](../DECISIONES.md).

## Qué hay que entregar

La causa del fallo, por escrito. No hay que implementar la solución. Si la raíz no cierra, se entrega el razonamiento hasta donde llegue. Enunciado en [README.md](README.md).

`UpPerimeters` agrega hijos hacia arriba y al cliente le funciona. `UpBoth` agrega a la vez por periodos y por perímetros, y falla. El periodo, el modo árbol-o-tags y la fórmula del indicador no son el sitio donde mirar primero: el enunciado los descarta.

## Criterios al analizarlo

- Seguir la diferencia entre las dos estrategias, no reescribir el motor.
- Separar hecho leído en el código de hipótesis.
- Cerrar con la causa, el síntoma que produciría y qué comprobaríamos para falsarla.
- El recorrido concreto se escribe aquí antes de dar la respuesta por cerrada.

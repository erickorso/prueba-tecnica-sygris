# Decisiones

Índice del proceso. Cada ejercicio se trabaja desde su `PLAN.md`. Al cerrarlo, el criterio concreto (asunciones, alternativas descartadas y preguntas) queda en el `DECISIONES.md` de esa carpeta. Este archivo no sustituye esos documentos: los enlaza y fija lo que vale para todos.

## Planes

- [JS — gestor de tareas](js-exercises/task-manager/PLAN.md). Cerrado.
- [PHP — agregador](php-exercises/aggregator/PLAN.md). Cerrado.
- [SQL](sql-exercises/PLAN.md). Cerrado.
- [Debug](debug-exercises/PLAN.md). En curso.
- Preguntas generales: no tienen carpeta. El plan se escribe al abrir `Preguntas Generales.md`.

## Criterios de diseño

- SOLID donde haya una responsabilidad real. No se crea una clase por principio.
- Un archivo, una razón para cambiar. Por encima de unas 80 líneas, extraer.
- Se extrae una función cuando otra parte del mismo ejercicio la puede usar, o cuando mezclarla obliga a testear dos cosas a la vez.
- No se comparte código de producción entre «construir» y «revisar». La revisión evalúa la entrega ajena; reescribirla para unificarla cambia el ejercicio.
- La superficie pública es la que fija el enunciado. En JS el require sigue siendo `src/taskManager.js`; por dentro, una carpeta por responsabilidad.
- YAGNI: no se adelanta el alcance de la parte 2 dentro de la parte 1.

## Qué se considera un 10

- Los tests demuestran la regla. Si se quita el límite de concurrencia, o la agregación ignora un ciclo, un test falla.
- Cero dependencia del reloj real, de la red o del orden en que terminan las promesas.
- El historial de git se lee como el proceso: un commit por comportamiento, no un volcado final.
- `DECISIONES.md` e `INFORME-REVISION.md` dicen qué se interpretó, qué se descartó y qué impacto tiene. Pocas preguntas, y solo si la respuesta cambiaría la solución.
- La suite que venía en verde sigue en verde. Los tests nuevos no relajan los anteriores.
- SQL, debug y las preguntas abiertas se responden con el razonamiento al lado. No hay tests ahí porque el enunciado no los pide.

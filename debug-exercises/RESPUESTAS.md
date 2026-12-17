# Debug

Periodo, árbol-o-tags y la fórmula del indicador quedan fuera: el enunciado los descarta. El arreglo está en `clases/AggregationUpBoth.py`.

## Hecho leído

`UpPerimeters` solo sube hijos de perímetro en el periodo que le pasan. El cliente lo ve bien porque esa es la única dimensión que toca.

`UpBoth`, si hay hijos en los dos árboles y alguna fila en ese cruce, entra en modo `default` (`__get_aggregation_mode`). Ahí no suma los dos resultados. Prueba el eje prioritario y, si `pd.notna`, lo devuelve:

- prioridad `periods`: `__aggregate_up_both_non_calculated_indicator_priority_periods` sale en `value_up_by_periods_tree`
- si no: `__aggregate_up_both_non_calculated_indicator_priority_perimeters` sale en `value_up_by_perimeters_tree`

El otro eje no se llega a sumar. El docstring de `_aggregate_recursively` dice que se suman los dos árboles. El código se queda con el primero que tenga dato.

El fallback, cuando ese primero viene vacío, es `__sum_perimeter_aggregations_for_each_child_period` o `__aggregate_periods_for_each_perimeter`. Los dos reducen con `sum()` de Python. No pasan por `__aggregation_controller`, que es quien en `UpPerimeters` elige suma, media, cuenta, concat o bool. `perimeters_strategy` entra en `__aggregate_periods_for_each_perimeter` y no se usa para combinar.

## Causa

Al pasar el indicador a `up-both`, un padre con datos en el eje prioritario pierde el otro eje. `UpPerimeters` no lo pierde porque nunca mira ese otro eje.

## Síntoma

El total del padre coincide con un solo árbol. Si el prioritario viene vacío y el indicador no es una suma, el `sum()` del fallback mezcla medias o lanza al concatenar texto.

## Qué lo falsaría

Un padre con valor en los hijos de perímetro del periodo actual y valor en un periodo hijo. Si `UpBoth` devuelve la suma de los dos, el corte no es este. Si devuelve solo el prioritario, lo es.

## El trozo que se cambia

El corte está en las dos prioridades. Este es el de perímetros. El de periodos es el mismo, con los ejes al revés. Last/avg no se toca: sumar un último periodo no es este fallo.

Antes, el primer eje con dato salía y el otro no se calculaba:

```python
value_up_by_perimeters_tree = perimeters_strategy.aggregate(
    period_id=period_id,
    perimeter_id=perimeter_id,
    year=year,
    indicator_id=indicator_id,
)

if pd.notna(value_up_by_perimeters_tree):
    return value_up_by_perimeters_tree
```

Ahora los dos ejes y el cruce entran en la misma lista, y `__combine_partials` los junta:

```python
partials = []
if pd.notna(value_up_by_perimeters_tree):
    partials.append(value_up_by_perimeters_tree)

value_up_by_periods_tree = periods_strategy.aggregate(
    period_id=period_id,
    perimeter_id=perimeter_id,
    year=year,
    indicator_id=indicator_id,
)
if pd.notna(value_up_by_periods_tree):
    partials.append(value_up_by_periods_tree)

value = self.__sum_perimeter_aggregations_for_each_child_period(
    perimeters_strategy=perimeters_strategy,
    period_id=period_id,
    perimeter_id=perimeter_id,
    year=year,
    indicator_id=indicator_id,
)
if pd.notna(value):
    partials.append(value)

return self.__combine_partials(partials)
```

En los dos reductores del cruce, `return sum(results) if results else None` pasa a `return self.__combine_partials(results)`. Los números se suman. Los textos se concatenan. `sum()` de Python lanzaba al recibir texto.

# Respuestas SQL

Sin base de datos levantada. Dialecto: MySQL / MariaDB, el del `CREATE`.

## 1. Duplicados

El enunciado llama «último» al mayor `ID` y pide borrar el resto. `ID` es `AUTO_INCREMENT` y no hay fecha. Ese borrado no se ejecuta.

Lo repetido es `Shared_id`, no `ID`. Cada fila tiene su propio `ID`. El código de integración trata ese `Shared_id` como la identidad del hecho: si existe, actualiza; si no, inserta. El fallo está en cómo se genera ese código. Dos filas con el mismo código, aunque sean el mismo empleado y el mismo día, pueden ser dos imputaciones que el generador juntó: otra actividad, otras horas, otro hecho. Borrar una pierde datos. El mismo día no alcanza para demostrar que son la misma.

La limpieza reescribe la clave y conserva las filas. A cada fila del grupo se le añade su `ID`, así el código deja de mezclarlas y las horas de las dos siguen en la tabla. La fecha pasa a ser columna. Ni ese `UPDATE` ni un `DELETE` posterior corren solos: los aprueba un supervisor, con el proceso escrito. Hasta esa aprobación no se modifica ni se borra nada.

El orden es fijo. Se documenta qué grupos salen, cuántas filas toca y qué sentencia se va a ejecutar. Se hace el backup de la base, fuera de la sesión, y se comprueba que restaura. El supervisor aprueba ese lote. Solo entonces se ejecuta. En el acta quedan quién aprobó, cuándo, el archivo del dump y las filas de antes y de después. `CREATE TABLE ... AS SELECT` no sustituye al dump: copia filas en la misma instancia, sin clave ni índices, y un `CREATE` en MySQL/MariaDB hace commit implícito.

```sql
mysqldump --single-transaction --routines --triggers NOMBRE_BD > imputacion-antes.sql
```

Con el dump verificado y el lote aprobado, el `UPDATE` separa las claves. Un `Shared_id` sin duplicados no se toca. No hay `DELETE` en este paso.

```sql
START TRANSACTION;

SELECT Shared_id, COUNT(*) AS copias, MIN(ID) AS primera, MAX(ID) AS ultima
FROM IMPUTACION
GROUP BY Shared_id
HAVING COUNT(*) > 1;

UPDATE IMPUTACION AS i
JOIN (
    SELECT Shared_id
    FROM IMPUTACION
    GROUP BY Shared_id
    HAVING COUNT(*) > 1
) AS dup
    ON dup.Shared_id = i.Shared_id
SET i.Shared_id = CONCAT(i.Shared_id, '#', i.ID);

COMMIT;
```

Si el `SELECT` no cuadra, `ROLLBACK`. El dump se conserva. El `CONCAT` guarda el código viejo y el `ID` de la fila, así se puede ver qué juntó el generador. El criterio por defecto sigue siendo conservar el dato y tener backup: ni soft delete ni borrado físico mientras la clave sea la que falló.

Con la fecha ya en columna, el paso siguiente es una heurística, no un borrado. Un empleado no puede tener dos o más imputaciones el mismo día cuya suma pase de 8 horas. Eso marca el día como imposible: o hay un duplicado o las horas están mal. Una sola fila, aunque pase de 8, no entra en esta regla.

```sql
SELECT Codigo_empleado, Fecha,
       COUNT(*) AS imputaciones,
       SUM(Horas) AS horas_del_dia
FROM IMPUTACION
GROUP BY Codigo_empleado, Fecha
HAVING COUNT(*) >= 2
   AND SUM(Horas) > 8;
```

El `SELECT` no dice qué fila sobra. Borrar el grupo entero se lleva también las horas válidas de ese día. Esa lista es otro lote: mismo backup, misma acta, y solo se borra o se modifica lo que el supervisor apruebe. El índice de esa lectura es `(Codigo_empleado, Fecha)`.

```sql
CREATE TABLE IMPUTACION_backup AS SELECT * FROM IMPUTACION;
```

## Diseño de `IMPUTACION`

El `CREATE` no llega a crear la tabla, y aunque se arreglara la sintaxis el modelo no impide el fallo que hubo.

- `Actividad bigint(20) unsigned DEFAULT` no es SQL válido. `DEFAULT` exige un valor, o se escribe `DEFAULT NULL`.
- `Emp_act_qc_index` usa `Quincena` y esa columna no está. El negocio dice que `Shared_id` es empleado + fecha + actividad, pero la fecha no existe más que dentro de un `varchar`. La quincena, si importa, es una columna.
- `Shared_id` es la clave de la integración y solo tiene un índice no único. Por eso dos importaciones pueden insertar el mismo código. Después de separar las filas, `UNIQUE (Shared_id)` evita otra colisión del código, y el `KEY Shared_id_index` sobra. La identidad del hecho es otra: `UNIQUE (Codigo_empleado, Fecha, Actividad)`. Un `INSERT ... ON DUPLICATE KEY UPDATE` va sobre esas tres columnas. Sobre el código viejo, o sobre un hash nuevo cada vez, volvería a insertar o a pisar dos imputaciones distintas.
- `Horas decimal(50,14)` guarda 50 dígitos para unas horas. Con `decimal(10,2)` basta. Los 14 decimales hacen que dos importaciones del mismo dato parezcan distintas.
- `Codigo_empleado` y `Actividad` aceptan `NULL` aunque identifican la imputación. Si pueden faltar, `Shared_id` y las columnas se desalinean.
- `utf8` en MySQL antiguo es de tres bytes. `utf8mb4` cubre el texto que puede venir en un código de 128 caracteres.
- `Codigo_empleado_index` es redundante con `Emp_act_index (Codigo_empleado, Actividad)`: el compuesto ya cubre la búsqueda solo por empleado. `Actividad_index` sí hace falta si se filtra por actividad sin empleado.

`Shared_id` no se arma con la fecha. La zona y el locale cambian según quién ejecuta: `new Date('2025-01-01')` es medianoche UTC y en un offset negativo cae en el día anterior; `toLocaleDateString()` usa el locale de esa máquina; `CURDATE()` en MySQL usa el `time_zone` de la sesión. El mismo instante sale con tres fechas. La columna `Fecha` es el día `YYYY-MM-DD` que eligió el usuario, sin hora, escrito por el servidor en una zona fija.

El código externo es un hash aleatorio de una librería estándar (`UUID()` en la base, o `crypto.randomUUID` en el servidor), más el `ID` de esa fila. Solo se genera en el save, cuando la fila nace. En el update se usa el mismo `Shared_id`: la otra aplicación lo manda y aquí se busca esa fila. Generarlo otra vez en el update no la encuentra e inserta una segunda. Una función propia solo si sustituye a esa librería y corre en el mismo sitio. No hashea una fecha formateada en local.

No hay claves ajenas hacia empleado o actividad. Solo las añadiría si esas tablas viven en esta misma base y la integración no puede dejar un código huérfano. Si la otra aplicación es la fuente y aquí solo se replica, una FK rechazaría importaciones válidas por un orden de llegada.

## 2. Consulta

Sin `EXPLAIN`: no hay base levantada ni tamaños. Los `id` que aparecen en los `JOIN` se toman como clave primaria. El orden de los `INNER JOIN` no cambia el resultado; el de `TABLE_G` se queda en `LEFT`.

Lo que hay que cambiar, antes de añadir índices:

- `SELECT DISTINCT(col)` no distingue una columna. En MySQL `DISTINCT` aplica a toda la fila, y aquí sobra: quien deduplica es el `GROUP BY`.
- El `GROUP BY` solo lleva `TABLE_E.field_4033` y `TABLE_G.field_4019`. `country`, `entity_name` y `Description` no están agrupados ni agregados. Con `ONLY_FULL_GROUP_BY` (por defecto en MySQL 5.7+) la consulta no ejecuta. Sin ese modo, MariaDB devuelve un valor cualquiera del grupo. El `ORDER BY TABLE_A.field_4302` cae en el mismo caso. Esas tres expresiones entran en el `GROUP BY`.
- `UPPER(field_4302)` impide usar un índice. Si la collation es case-insensitive, la comparación es `field_4302 = 'ENTITY'`. Si tiene que distinguir mayúsculas, columna generada almacenada con el valor en mayúsculas, e índice sobre ella.
- El `OR` cruza `TABLE_A` y `TABLE_B`. El optimizador no usa a la vez el índice del nombre y el del `LIKE`. Son dos ramas con `UNION ALL`. La segunda excluye `field_4302 = 'ENTITY'` para no sumar dos veces la fila que cumple las dos.
- `LIKE 'SECONDARY%'` sí puede usar índice: el patrón tiene prefijo fijo.
- `TABLE_G` no convierte el `LEFT` en `INNER`. Una fila de `E` sin pareja queda en el grupo `field_4019` nulo. Si una fila de `E`, de `A` o de `H` casa con varias, el `SUM` de `TABLE_C` se multiplica. `TABLE_C` se agrega por `field_3873, field_3874` antes de esos joins. El texto no entra en el `JOIN`: si `TEXT_FIELD_E` es `TEXT`, no hay índice útil para la igualdad, y un prefijo no compara el valor entero. La pareja ya está en `G.id` y `G.field_4015`.

```sql
SELECT
    country,
    entity_name,
    ROUND(SUM(amount), 0) AS amount,
    ROUND(SUM(deviation), 0) AS budget_deviation_amount,
    ROUND(SUM(budget), 0) AS budget_amount,
    description
FROM (
    SELECT
        b.field_4780 AS country,
        a.field_4302 AS entity_name,
        c.amount AS amount,
        c.deviation AS deviation,
        c.budget AS budget,
        e.TEXT_FIELD_E AS description,
        e.field_4033 AS group_e,
        g.field_4019 AS group_g
    FROM TABLE_A AS a
    INNER JOIN TABLE_D AS d ON d.id = a.field_4052
    INNER JOIN (
        SELECT field_3873, field_3874,
               SUM(field_3877) AS amount,
               SUM(field_3881) AS deviation,
               SUM(field_3878) AS budget
        FROM TABLE_C
        GROUP BY field_3873, field_3874
    ) AS c ON c.field_3873 = d.id
    INNER JOIN TABLE_F AS f ON f.id = c.field_3874
    INNER JOIN TABLE_E AS e ON e.field_4024 = f.id
    INNER JOIN TABLE_H AS h ON h.field_4785 = d.id
    INNER JOIN TABLE_B AS b ON b.id = h.field_4786
    LEFT JOIN TABLE_G AS g
        ON g.id = e.field_4033
       AND g.field_4015 = e.field_4034
    WHERE a.field_4307 = 1
      AND a.field_4302 = 'ENTITY'

    UNION ALL

    SELECT
        b.field_4780, a.field_4302, c.amount, c.deviation, c.budget,
        e.TEXT_FIELD_E, e.field_4033, g.field_4019
    FROM TABLE_B AS b
    INNER JOIN TABLE_H AS h ON h.field_4786 = b.id
    INNER JOIN TABLE_D AS d ON d.id = h.field_4785
    INNER JOIN TABLE_A AS a ON a.field_4052 = d.id
    INNER JOIN (
        SELECT field_3873, field_3874,
               SUM(field_3877) AS amount,
               SUM(field_3881) AS deviation,
               SUM(field_3878) AS budget
        FROM TABLE_C
        GROUP BY field_3873, field_3874
    ) AS c ON c.field_3873 = d.id
    INNER JOIN TABLE_F AS f ON f.id = c.field_3874
    INNER JOIN TABLE_E AS e ON e.field_4024 = f.id
    LEFT JOIN TABLE_G AS g
        ON g.id = e.field_4033
       AND g.field_4015 = e.field_4034
    WHERE b.field_4302 LIKE 'SECONDARY%'
      AND a.field_4307 = 1
      AND a.field_4302 <> 'ENTITY'
) AS filtered
GROUP BY country, entity_name, description, group_e, group_g
ORDER BY entity_name
LIMIT 1000;
```

Índices que salen de un predicado o de un `JOIN`. No hay uno para el `ORDER BY`: ordena el resultado ya agrupado y el `LIMIT` no se puede aplicar antes.

- `TABLE_A (field_4307, field_4302, field_4052)`. El `WHERE` iguala `field_4307` y `field_4302`; `field_4052` es el salto a `TABLE_D`.
- `TABLE_B (field_4302)`. Lo usa la rama del `LIKE 'SECONDARY%'`. `B.id` ya es la clave del otro `JOIN`.
- `TABLE_C (field_3873, field_3874)`. Es el `GROUP BY` de la suma y el `JOIN` con `D` y con `F`.
- `TABLE_E (field_4024)`. Equijoin contra `TABLE_F.id`.
- `TABLE_H (field_4785, field_4786)` en la primera rama, y `(field_4786, field_4785)` en la segunda. Cada rama entra a `H` por una columna distinta.

No añado índice en `TABLE_G`: se busca por `id`. Tampoco en `field_4019`: solo sale en el `GROUP BY`, no filtra. `TABLE_D` y `TABLE_F` se unen por su `id`.

Pregunta que cambiaría el `GROUP BY`: si `country`, `entity_name` y `description` dependen de `(field_4033, field_4019)`, no se añaden al grupo. Si una fila de `E` casa con varias de `G`, de `A` o de `H`, la suma preagregada de `C` se vuelve a repetir y el grano de esa suma tiene que ser el de la fila de salida, no el par `(field_3873, field_3874)`.

# Preguntas generales

Sin código de producción. Cada pregunta deja la decisión que cambia el diseño y lo que no se haría.

## 1. Reportes PDF semanales por email

Tres preguntas antes de estimar. Si la respuesta cambia, cambia el diseño.

- El PDF lo abre quien recibe el correo, o el correo solo lleva un enlace con caducidad. Con datos de perfil, el adjunto se reenvía y sale de la plataforma. El enlace no.
- «Cada semana» es el lunes a las 8 en la zona de la empresa, no la hora del navegador de quien programó. La zona va guardada con la programación.
- El informe es el mismo que ya ve el usuario en pantalla, acotado a su perfil, o es otro recorte. Si es el mismo, la consulta no se copia en el job.

No se añade un lenguaje para este job. Corre en el de la plataforma. El PDF se genera en el servidor, desde HTML, fuera de la petición web. La programación es una fila: usuario, día de la semana, zona, activa. La idempotencia es esa fila: usuario + semana. Dos workers no envían dos veces. Si el proceso muere después de que el correo salió, la fila ya está marcada y no se repite.

El enunciado no pide Celery, Redis ni GCP. La cola y el permiso son los que la plataforma ya tenga. Si esa cola es Celery, el broker es el suyo y no se monta otro. Quién programa y quién abre el enlace es el permiso que ya existe. No se diseña una IAM nueva para un reporte.

Tareas, en este orden:

1. Esas tres respuestas y el contrato del correo.
2. La tabla de programaciones y la semana en zona de empresa.
3. La consulta del informe, la de pantalla, con el alcance del perfil.
4. El render del PDF y la plantilla versionada. Una plantilla, no una por usuario.
5. El worker que reclama la fila, genera, envía y marca el envío. Si el proceso muere después de que el correo salió, no se repite.
6. Fallo, reintento y un interruptor para parar la tanda.

En producción se mira programados, enviados y fallidos. El primer envío es a una cuenta interna. No se registra el PDF ni el cuerpo del correo. Si el generador se cae, la semana queda en fallo y se reintenta. No se da por enviada.

## 2. MySQL a MariaDB, 24/7

MariaDB no es un MySQL más nuevo. Con MySQL 8 el binlog no lo puede seguir un MariaDB actual: no hay una réplica nativa que se ponga al día y se promocione. Si la versión fuera 5.7, esa réplica sí se evaluaría. Esa comprobación va primero, porque cambia el corte.

Eso es lo único propio de este par. El backup comprobado, las cuentas, los checksums, la copia en caliente, el tramo final en solo lectura y no escribir en las dos a la vez valen para cualquier motor. Lo que cambia es si el destino puede seguir el binlog del origen. MySQL a MySQL, o Postgres con réplica lógica, puede ahorrarse ese tramo. Aquí no.

Antes de tocar producción:

- Inventario de lo que el código usa de verdad: `sql_mode`, `utf8mb4`, JSON, CTE, ventanas, columnas generadas, eventos, triggers y el motor. Solo InnoDB entra en el plan.
- Un dump de producción, restaurado en MariaDB, con la suite de la aplicación y las consultas lentas reales. Lo que no pasa ahí no se migra.
- Tamaño y el tiempo de una carga. De eso sale cuánto dura la ventana, no un deseo de corte cero.

Integridad: el backup de la base se hace y se comprueba que restaura antes de la carga. Después, por tabla, cuentas de filas y checksum, no el tamaño del archivo. `AUTO_INCREMENT` por encima del máximo. Usuarios, permisos, rutinas y triggers. Un supervisor aprueba el acta: dump, cuentas y checksums. Sin eso no hay corte.

La copia grande va con la base de origen todavía en escritura (`mysqldump --single-transaction`). Al terminar, la aplicación pasa a solo lectura el tiempo de copiar lo que cambió desde el snapshot, volver a contar y a comprobar checksums. Ese es el corte. Escribir en las dos a la vez parte los datos. Cuando las cuentas cuadran, el proxy apunta a MariaDB y MySQL queda intacto, sin recibir escrituras nuevas.

La reversión sin pérdida solo existe antes de la primera escritura en MariaDB: el proxy vuelve a MySQL. Después de esa escritura, volver a MySQL tira lo nuevo. Para poder volver atrás con los datos nuevos hace falta una copia de ese binlog hacia un MySQL que se pueda promocionar, probada antes del corte. Si esa copia no está probada, el plan de reversión es no aceptar escrituras en MariaDB hasta la decisión, no un botón mágico después.

Pruebas: la suite contra MariaDB y un ensayo con una copia de producción. El ensayo mide la ventana. Si no cabe en lo que el negocio acepta, no se ejecuta.

El proxy no apunta a MariaDB, ni a otro motor, al terminar la carga. Antes se enlaza UAT a esa base y se prueba la aplicación ahí: la suite, los flujos de un usuario y las consultas que el ensayo marcó como lentas. Si UAT no cuadra, producción sigue en el motor de origen. El día del corte, las cuentas y los checksums van firmados en el acta, y el enlace de producción es el mismo paso que UAT ya pasó.

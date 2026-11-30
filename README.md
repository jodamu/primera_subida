# Mi Finanzas

Aplicación web en PHP 8.3 y MySQL 8 para organizar finanzas personales y del hogar. Incluye autenticación, hogares, cuentas y movimientos, deudas y tarjetas, informes mensuales, presupuestos, metas de ahorro, importación CSV, conciliación manual, tendencias y restauración aditiva de respaldos.

## Requisitos

- PHP 8.3 o superior con `pdo_mysql`, `mbstring`, `openssl` y `fileinfo`.
- MySQL 8.0.16 o superior (para que se apliquen las restricciones `CHECK`).
- Composer 2.
- Apache con `mod_rewrite` y `AllowOverride All`, o una configuración equivalente.
- HTTPS habilitado en producción.

## Despliegue inicial en el hosting

Sube el proyecto al directorio configurado para `finanzas.jodamuover.com`. El archivo `.env` se crea solo en el servidor; el SFTP está configurado para excluirlo. La configuración de Apache bloquea también el acceso web a ese archivo.

En Terminal/SSH del hosting:

```sh
cd /home/jodamuover-finanzas/htdocs/finanzas.jodamuover.com
composer install --no-dev --optimize-autoloader
cp .env.example .env
chmod 600 .env
nano .env
```

En `.env`, configura `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASSWORD` con los datos del panel de hosting, y completa las variables `MAIL_*` con la configuración que te dio tu proveedor SMTP. Mantén `APP_URL` en la URL HTTPS canónica. No compartas ese archivo ni pegues contraseñas en el chat. La base de datos debe existir y el usuario debe tener permisos sobre ella.

Luego ejecuta:

```sh
php -v
php -m | grep -E 'pdo_mysql|mbstring|openssl'
composer check-platform-reqs
php bin/migrate.php
php bin/check-install.php
```

En Windows PowerShell del servidor, si `grep` no está disponible, utiliza:

```powershell
php -m
```

Visita `https://finanzas.jodamuover.com/health`; debe responder `{"status":"ok"}`. Después abre el sitio, crea la primera cuenta y confirma el correo de verificación. La primera persona registrada queda como propietaria del hogar; desde su hogar puede generar una invitación para el otro integrante.

## Actualización: cuentas y movimientos

La migración `002_create_financial_core.sql` crea las tablas de cuentas, categorías, operaciones, movimientos y transferencias, y amplía `audit_log`. El usuario ya ejecutó esta migración en el hosting; conserva la siguiente sección como referencia.

El migrador omite migraciones ya registradas; no borres tablas ni el historial de migraciones. Si una migración muestra un error, detente y comparte el mensaje sin incluir contraseñas ni el contenido de `.env`.

## Actualización: deudas, informes y acceso

Antes de subir una migración a producción, genera un respaldo de la base de datos. Después de subir los archivos, conéctate por SSH:

**No reemplaces el `.env` existente.** Edita ese archivo solo en el servidor y añade las variables SMTP de `.env.example`: `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME`. Mantén `APP_URL` en la URL HTTPS canónica. Usa `tls` normalmente con el puerto 587 o `ssl` con 465, según los datos que te dio tu proveedor SMTP. No pegues secretos en el chat ni los subas al repositorio.

```sh
cd /home/jodamuover-finanzas/htdocs/finanzas.jodamuover.com
composer install --no-dev --optimize-autoloader
php -l index.php
find app bin config -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php bin/migrate.php
php bin/check-install.php
```

La migración `003_debts_reports_auth.sql` añade tokens de verificación y recuperación, deudas/tarjetas y la categoría de intereses. No elimina datos existentes; las cuentas existentes quedan marcadas como verificadas. `check-install.php` debe mostrar `[OK]` para la migración de Fase 3, SMTP/HTTPS y Symfony Mailer antes de probar los correos.

En el sitio, comprueba lo siguiente:

1. Inicia sesión con la cuenta existente y confirma que cuentas, movimientos e integrantes sigan disponibles.
2. Usa recuperación de contraseña con tu propia cuenta y revisa que llegue el correo; cambia la contraseña solo si estás listo para usarla en el siguiente inicio de sesión.
3. En una base de pruebas, crea una tarjeta, registra una compra y un pago. La compra debe aparecer una sola vez como gasto; el pago reduce la deuda y el saldo bancario, sin duplicar el gasto.
4. Comprueba informes por mes y por espacio personal/familiar. Los desembolsos y abonos a capital no son ingresos ni gastos; los intereses sí son gastos.
5. Como propietario, cambia un integrante entre administrador e integrante y suspéndelo/reactívalo. Un administrador puede consultar integrantes, pero no cambiar roles.

No uses importes de prueba en una cuenta financiera real. Si no dispones de una base de pruebas, limita la comprobación inicial a rutas, correo y configuración; acuerda antes cómo registrar y anular movimientos de prueba.

La aplicación permite crear cuentas personales y familiares, registrar ingresos, gastos y ajustes, transferir entre cuentas del mismo espacio y moneda, y anular operaciones mediante movimientos compensatorios. Los saldos se calculan desde el saldo inicial y los movimientos confirmados. Los gastos respetan el saldo disponible y el sobregiro configurado. Las tarjetas y préstamos usan un registro de pasivos separado para evitar contar un pago como un segundo gasto.

Prueba en el sitio: crea una cuenta con saldo inicial, registra un ingreso y un gasto, verifica el saldo, transfiere entre dos cuentas del mismo espacio, intenta un gasto que exceda el saldo disponible y confirma que se rechaza; luego anula una operación y comprueba que se conserva su historial y se refleja el movimiento compensatorio. También verifica que una cuenta personal no sea visible para el otro usuario y que las cuentas familiares requieran rol propietario/administrador para crearse.

## Actualización: planificación financiera

Antes de aplicar la migración `004_financial_configuration_and_planning.sql`, crea un respaldo completo desde el panel del hosting. Sube los archivos nuevos sin reemplazar `.env` y ejecuta en SSH:

```sh
cd /home/jodamuover-finanzas/htdocs/finanzas.jodamuover.com
composer install --no-dev --optimize-autoloader
find app bin config -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php -l index.php
php bin/migrate.php
php bin/check-install.php
```

El migrador aplicará las migraciones pendientes en orden (incluida la Fase 3 si aún no está registrada). Si alguna falla, detente y comparte solo el mensaje de error, sin credenciales ni contenido de `.env`; no repitas a ciegas una migración que se haya aplicado parcialmente.

La Fase 4 permite configurar el ciclo y umbral del presupuesto por espacio; solo propietarios y administradores pueden cambiar parámetros o presupuestos del hogar. Los presupuestos suman gastos confirmados por categoría y respetan anulaciones. Las metas guardan sus aportes y retiros en un libro separado: no cambian saldos ni informes de ingresos/gastos. La importación acepta CSV genérico con encabezados mapeados, hasta 2 MB y 1.000 filas; revisa la vista previa y los duplicados antes de confirmar. En el panel PHP del hosting configura `upload_max_filesize` en al menos `2M` y `post_max_size` en al menos `3M`.

Para validar en una base de pruebas, comprueba: cambiar entre parámetros personal/familiares y rechazar la edición por un miembro sin rol; crear un presupuesto, registrar un gasto y comprobar el avance; aportar y retirar de una meta y comprobar que el saldo de cuenta/informe no cambia; importar un CSV con `Fecha,Valor,Descripción,Categoría`, verificar la vista previa y confirmar, y volver a cargar el mismo archivo para revisar la deduplicación. No uses movimientos de prueba en una cuenta real.

### Recordatorios diarios

Los recordatorios por correo están desactivados de forma predeterminada. Para usarlos, configura SMTP en `.env`, actívalos en los parámetros del espacio y programa una tarea diaria en el cron del hosting. Desde SSH, prueba primero:

```sh
php bin/send-reminders.php
```

En cPanel agrega una tarea diaria, por ejemplo a las 8:15 a. m. (hora del servidor):

```cron
15 8 * * * /usr/bin/php /home/jodamuover-finanzas/htdocs/finanzas.jodamuover.com/bin/send-reminders.php
```

Si tu hosting usa otra ruta de PHP, reemplaza `/usr/bin/php` por la ruta que te indique el proveedor. El comando notifica cuando un presupuesto alcanza su umbral o se acerca la fecha de una meta; registra cada entrega para evitar reenvíos. Revisa el log de tareas si el comando informa envíos fallidos. No habilites recordatorios hasta probar SMTP.

## Actualización: panel, movimientos recurrentes y exportación

Antes de aplicar la migración `005_recurring_movements.sql`, crea un respaldo completo desde el panel del hosting. Sube los archivos nuevos sin reemplazar `.env` y ejecuta por SSH:

```sh
cd /home/jodamuover-finanzas/htdocs/finanzas.jodamuover.com
composer install --no-dev --optimize-autoloader
find app bin config -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php -l index.php
php bin/migrate.php
php bin/check-install.php
```

El migrador aplica las migraciones pendientes en orden. Confirma que las fases anteriores aparezcan aplicadas y que `check-install.php` muestre `[OK]` para las fases 3, 4 y 5. Si hay un error, detente y comparte solo el mensaje, sin credenciales ni datos de `.env`; no repitas una migración parcial a ciegas.

El panel de inicio muestra el flujo de caja mensual, gastos por categoría y saldos de cuentas activas, con selector de mes y espacio personal/familiar. Los informes se pueden descargar en CSV compatible con hojas de cálculo o imprimir desde el navegador y guardar como PDF. El respaldo descargable es JSON: incluye tus datos personales y los hogares a los que tienes acceso, pero excluye contraseñas, tokens y secretos de configuración. Guárdalo en un lugar privado. La restauración aditiva está disponible desde **Planificación → Restaurar respaldo**; permite una vista previa y exige elegir el destino de cada hogar.

Las programaciones recurrentes admiten ingresos y gastos semanales, mensuales o anuales. Al llegar la fecha aparecen como pendientes en `Movimientos recurrentes`; ningún movimiento se agrega a una cuenta ni modifica saldos hasta que pulses **Revisar y confirmar**. No necesitan cron. En meses sin el día programado (por ejemplo, el 31), se usa el último día del mes. Para probar, usa una cuenta y base de pruebas; comprueba el movimiento pendiente antes de confirmarlo y verifica que se registre una sola vez. Pausar una programación no la elimina y su historial confirmado se conserva.

## Fase 6: proyección, plan de deudas y alertas

Esta fase no añade migraciones. Requiere que las migraciones 003, 004 y 005 estén aplicadas para que estén disponibles deudas, presupuestos y movimientos recurrentes. Sube los archivos sin reemplazar `.env`; en SSH ejecuta `php -l index.php`, el lint de PHP descrito arriba y `php bin/check-install.php`. No se necesita volver a ejecutar una migración nueva; `php bin/migrate.php` omitirá las registradas.

- **Proyección** (`/forecast`): suma los saldos actuales de las cuentas activas del espacio elegido y estima 30, 60 y 90 días con los movimientos recurrentes activos. Es solo informativa: no confirma recurrencias ni cambia saldos. Los importes son estimaciones, no incluyen ingresos o gastos no programados, y los movimientos vencidos pueden aparecer como estimados aunque sigan pendientes de confirmación.
- **Plan de deudas** (`/debt-plan`): permite probar un pago mensual por deuda y estima meses e intereses, con pagos al final del mes y tasa anual dividida entre 12. No guarda el importe ni registra pagos. Si la tasa no está registrada, la simulación supone 0%; confirma tasas, cuotas y condiciones con la entidad. Las tarjetas muestran el próximo día de pago conocido, pero la aplicación no guarda el valor mínimo ni el saldo facturado de cada ciclo.
- **Alertas en el inicio**: muestra presupuestos que alcanzaron el umbral configurado, movimientos recurrentes próximos o pendientes, y fechas de pago cercanas de tarjetas activas con saldo. Son avisos internos; no se envían correos nuevos ni se conoce si una factura concreta ya fue pagada.

Prueba estas funciones con una base de pruebas: crea una recurrencia y confirma que la proyección la incluya sin cambiar el saldo; compara una deuda sin interés con pagos hipotéticos y luego con una cuota menor que el interés mensual estimado; revisa alertas de un presupuesto que supere su umbral y una recurrencia vencida. No registres cuotas de prueba en una cuenta real.

## Fase 7: seguimiento de deudas, tendencias y herramientas de datos

Antes de subir esta fase, descarga además un respaldo de la base de datos desde el panel del hosting. Sube los archivos nuevos sin reemplazar `.env` y ejecuta por SSH:

```sh
cd /home/jodamuover-finanzas/htdocs/finanzas.jodamuover.com
composer install --no-dev --optimize-autoloader
find app bin config -type f -name '*.php' -print0 | xargs -0 -n1 php -l
php -l index.php
php bin/migrate.php
php bin/check-install.php
```

La migración `006_phase_seven_financial_tools.sql` añade cuotas objetivo, lotes de conciliación y staging de respaldos. No borra datos existentes. Si la migración falla, detente y comparte solo el error; no la repitas a ciegas si pudo quedar aplicada parcialmente.

- **Cuota objetivo**: se puede guardar en cada deuda activa. Muestra los pagos registrados durante el mes (capital más interés) frente al objetivo. No programa, confirma ni registra pagos nuevos; en deudas familiares solo propietarios y administradores pueden cambiar el objetivo.
- **Tendencias** (`/trends`): resume ingresos, gastos y balance mes a mes para los últimos 12 meses y los compara con los 12 anteriores, usando la misma clasificación contable que los informes mensuales. El mes en curso puede estar incompleto.
- **Conciliación manual** (`/reconciliation`): acepta CSV de hasta 2 MB y 1.000 filas. Sugiere coincidencias exactas por cuenta, fecha, dirección e importe; cada decisión requiere confirmación. No crea ni modifica operaciones, movimientos ni saldos.
- **Restaurar respaldo** (`/backups/restore`): admite archivos JSON de formato 1 o 2, hasta 8 MB y 5.000 filas. Primero muestra una vista previa; cada hogar del respaldo se asigna manualmente al espacio personal, a un hogar administrado o se omite. La restauración usa una transacción, remapea relaciones y agrega solo lo que falta. Nunca borra ni reemplaza registros; si detecta una referencia incompatible, cancela toda la restauración. No importa usuarios ni credenciales.

Para validar en una base de pruebas, guarda una cuota objetivo y registra un pago de prueba para revisar el progreso; compara `/trends` con los informes mensuales de meses con anulaciones e intereses; carga un extracto CSV con una coincidencia y otra fila sin coincidencia, confirma decisiones y verifica que los saldos no cambien; por último, carga un respaldo de prueba, revisa el mapeo y restaura, confirmando que no se duplican datos ni se reemplaza un presupuesto existente. En el panel PHP del hosting configura `upload_max_filesize` en al menos `8M` y `post_max_size` en al menos `10M`. No uses datos financieros reales para probar.

## Interfaz AdminLTE

La aplicación usa AdminLTE 4 con Bootstrap 5 e iconos Bootstrap, con versiones fijadas y atributos de integridad para los recursos CDN. La política CSP permite esos recursos de `cdn.jsdelivr.net`; Composer no requiere paquetes adicionales porque AdminLTE es una dependencia de interfaz, no de PHP. Al subir cambios, conserva `index.php`, `app/Views/layout.php` y `assets/app.css` juntos para que funcionen la navegación adaptable, los estilos y la política CSP.

El panel usa un tema claro explícito para evitar que el modo oscuro automático de AdminLTE mezcle fondos oscuros con tarjetas claras. Incluye indicadores de ingresos/gastos/balance, gráficos en dos columnas en escritorio y una columna en móvil, estados vacíos y acceso a nuevos movimientos. Sube también `app/Views/dashboard.php` y recarga sin caché (Ctrl+F5). No requiere migraciones adicionales.

La corrección del renderizador en `index.php` permite recibir el bloque `data` de Presupuestos, Metas y Categorías sin que colisione con el argumento interno. Después de subirlo, comprueba esas tres pantallas en espacios personales y familiares: deben mostrar el espacio y formularios según los permisos, sin avisos de claves inexistentes.

## Fase 8: categorías, monedas, adjuntos y demostración

Las migraciones `007_custom_categories.sql` y `008_currency_attachments_notifications_demo.sql` añaden categorías por espacio, tasas manuales, metadatos de adjuntos, el indicador de hogar demo y nuevos tipos de notificaciones. No vuelvas a ejecutar manualmente migraciones registradas.

- **Categorías** (`/categories`): crear, renombrar, archivar y reactivar categorías propias. Las globales siguen disponibles; una categoría personal no puede usarse en otro espacio. En hogares solo propietarios y administradores gestionan categorías.
- **Monedas y tasas** (`/currencies`): las cuentas nuevas pueden usar COP, USD o EUR. Las transferencias exigen el mismo espacio y, entre monedas distintas, el importe recibido en destino. No se convierte automáticamente ni se registra un ingreso/gasto por cambiar de moneda. Las anulaciones compensan el importe original de cada cuenta.
- **Informes y panel**: informes, tendencias, presupuestos y proyección trabajan en COP; las compras con deuda e intereses en COP siguen incluidos en informes y presupuestos. Los saldos USD/EUR aparecen separados y su equivalente en COP es informativo, según la tasa manual; no se suma al informe ni representa una cotización oficial.
- **Adjuntos**: desde el historial de movimientos se pueden subir hasta cinco PDF/JPG/PNG/WebP por operación, de 1 byte a 5 MB cada uno. Se valida el tipo con Fileinfo; solo el propietario personal o miembros activos del hogar pueden acceder. La eliminación es lógica: impide descargar el adjunto, pero conserva el archivo en almacenamiento hasta su limpieza administrativa.
- **Correos**: al activar recordatorios en Configuración se incluyen presupuestos, metas, fechas de pago de tarjetas y próximas recurrencias. El resumen de la semana anterior se envía una vez por semana y destinatario/espacio, en la primera ejecución del cron desde el lunes según la zona horaria del espacio (con recuperación si el lunes no se ejecutó). Los destinatarios deben tener correo verificado. Los avisos de tarjeta señalan el día configurado, no una factura oficial ni una confirmación de pago.
- **Demostración**: Configuración permite crear un hogar aislado con cuentas, categorías, movimientos, transferencias, tarjeta, presupuesto, meta con aporte y recurrencia. Su creador, mientras mantenga rol propietario/administrador, puede eliminarlo con confirmación; también se borran los movimientos y archivos de ese hogar. Nunca uses ese espacio para datos reales. `DEMO_DATA_ENABLED=0` desactiva nuevas demostraciones sin impedir eliminar una existente; por defecto está habilitado.

### Subida y verificación en el servidor

Primero genera un respaldo completo de MySQL desde el hosting y conserva también `storage/attachments` si ya contiene archivos. El respaldo JSON financiero no incluye adjuntos ni tasas manuales; no sustituye al respaldo completo de base de datos y almacenamiento.

Sube el código sin sobrescribir `.env` ni `storage`. Si `composer.lock` fue actualizado en el servidor para resolver Symfony Mailer, conserva esa copia y sincronízala con el proyecto antes de reemplazarla. Ejecuta como el usuario propietario del sitio, **no como root**. Si Composer indica permisos incorrectos, un administrador debe corregir la propiedad de los archivos afectados; no uses permisos `777`.

En SSH, ejecuta cada bloque solo si el anterior termina sin errores:

```sh
cd /home/jodamuover-finanzas/htdocs/finanzas.jodamuover.com
composer install --no-dev --optimize-autoloader
composer check-platform-reqs
```

```sh
php -l index.php
find app bin config -type f -name '*.php' -print0 | xargs -0 -n1 php -l
```

```sh
php bin/migrate.php
php bin/check-install.php
```

El chequeo debe mostrar `[OK]` para Fileinfo, Mbstring y migraciones 007/008. Si una migración falla, detente: los `ALTER TABLE` pueden quedar aplicados parcialmente y no deben repetirse a ciegas.

Para adjuntos, el usuario PHP debe poder crear/escribir `storage/attachments` (directorio `750`, archivos `640`, con propietario/grupo apropiados). Mantén `upload_max_filesize` en al menos `8M` y `post_max_size` en al menos `10M`, como requiere la restauración JSON. Revisa también el límite del servidor web. Si se supera el límite total de POST, PHP puede descartar el formulario completo.

En Apache se bloquea `storage` mediante `.htaccess`. **Nginx no interpreta `.htaccess`**: antes de habilitar subidas, configura con el administrador el bloqueo web de `storage`, `app`, `bin`, `config`, `database`, `vendor`, pruebas, archivos ocultos y manifiestos. Verifica que una URL directa de un archivo almacenado devuelva 403/404 incluso con sesión; la descarga debe pasar exclusivamente por `/attachments/download`.

Con SMTP configurado, conserva una sola tarea diaria como usuario del sitio; también atiende el resumen semanal, no necesita un segundo cron:

```cron
0 8 * * * cd /home/jodamuover-finanzas/htdocs/finanzas.jodamuover.com && /usr/bin/php bin/send-reminders.php
```

Confirma la ruta de PHP con `command -v php` y usa el binario 8.3+ correspondiente al sitio. La hora del cron depende del servidor; los períodos se calculan con la zona horaria de cada espacio. Conserva la salida y errores en el sistema de registros del hosting, sin exponerlos por web.

### Prueba funcional con datos ficticios

1. En **Configuración → Crear datos de demostración**, crea el hogar y selecciónalo en Inicio. Sus saldos iniciales tras los movimientos de ejemplo deben ser **4.605.000,00 COP**, **550,00 USD** y **245,00 EUR**; la tarjeta debe adeudar **450.000,00 COP** y la meta acumular **250.000,00 COP**. El saldo COP presupone las tres categorías globales de gasto instaladas. Los gastos/ingresos mensuales dependen de las fechas del mes seleccionado.
2. Con las tasas demo (USD 4.000; EUR 4.400), los equivalentes deben ser **2.200.000,00 COP** y **1.078.000,00 COP**, sin sumarse a los informes. Cambia la tasa y confirma que no cambian los saldos originales.
3. Anula la compra demo de dólares: debe devolver 400.000 COP al origen y quitar 100 USD al destino, una sola vez. No debe contarse como ingreso/gasto en el informe.
4. Crea y archiva una categoría del hogar; confirma que deja de ofrecerse para nuevos movimientos sin borrar el historial. Prueba que no se pueda usar desde una cuenta personal.
5. Sube y descarga un PDF/imagen de prueba; rechaza un archivo mayor de 5 MB, un tipo no permitido y un sexto adjunto activo. Al eliminar uno, la descarga anterior debe dejar de funcionar. Prueba acceso desde una sesión sin permisos y sin sesión.
6. Activa recordatorios solo en un espacio de pruebas con correo verificado y SMTP. Ejecuta `php bin/send-reminders.php` dos veces: la segunda no debe repetir avisos ya enviados. Comprueba el período semanal indicado y los vencimientos.
7. Elimina la demostración y confirma que desaparecen su hogar, cuentas, movimientos y adjuntos, conservando todos los datos de otros espacios. Vuelve a crearla para verificar que no quedan referencias que bloqueen el proceso.

No se han ejecutado estas pruebas PHP/MySQL localmente: requieren el hosting o un entorno de pruebas con PHP 8.3 y MySQL 8.

## Página pública e indexación

La ruta `/` muestra una página pública en español para buscadores y visitantes. Las rutas de inicio de sesión, registro, invitaciones y la aplicación autenticada usan `noindex, nofollow`. `robots.txt` publica el sitemap, que contiene únicamente la página pública. El marcado estructurado describe la aplicación sin atribuirle módulos que aún no están disponibles.

## Metadatos de despliegue

`APP_URL` debe apuntar a la URL HTTPS canónica del sitio. Si se cambia el dominio, actualiza también `robots.txt` y `sitemap.xml`. No incluyas datos personales, cuentas financieras ni afirmaciones de certificación en contenido público sin verificarlas.

## Pruebas

Para instalar herramientas de desarrollo y ejecutar la suite en un entorno de desarrollo o pruebas:

```sh
composer install
composer test
```

Las pruebas nuevas de aislamiento de categorías se pueden ejecutar por separado con `composer test -- --filter CategorySpaceTest`.

No instalar dependencias de desarrollo en producción. No hay PHP ni Composer instalados en el equipo de desarrollo de este proyecto; los comandos de sintaxis, migración y verificación deben ejecutarse en el hosting. La suite PHPUnit debe ejecutarse en un entorno de pruebas con dependencias de desarrollo.

## Configuración de Apache

El `.htaccess` enruta las solicitudes al controlador frontal y bloquea el acceso web a configuración, migraciones, registros, dependencias y pruebas. Si el hosting no respeta `.htaccess`, configura el document root en un directorio público dedicado antes de publicar la aplicación.

## Estado

- Fase 1: estructura, conexión PDO, migración base, registro, inicio/cierre de sesión, límites de intentos, auditoría de eventos de acceso, hogares e invitaciones de siete días.
- Fase 2: cuentas y motor de movimientos implementados; migración ejecutada en el hosting, pruebas funcionales completas pendientes.
- Fase 3: código de tarjetas/deudas, informes, verificación/recuperación por correo y gestión de roles implementado; pendiente subir archivos, configurar SMTP, ejecutar la migración y probar en el hosting.
- Fase 4: configuración financiera por espacio, presupuestos, metas, importación CSV y recordatorios programados implementados; pendiente subir archivos, aplicar la migración y validar en el hosting.
- Fase 5: panel de flujo de caja, movimientos recurrentes con confirmación manual, exportación mensual CSV/PDF e información financiera en respaldo JSON; pendiente subir archivos, aplicar la migración y validar en el hosting.
- Fase 6: proyección estimada de caja, simulación de pago de deudas y alertas internas; implementada sin migración nueva, pendiente validación con datos de prueba en el hosting.
- Fase 7: cuota objetivo de deudas, tendencias, conciliación y restauración aditiva; requiere migración 006 y validación en el hosting.
- Fase 8: categorías propias, cuentas COP/USD/EUR y tasas manuales, adjuntos privados, correos ampliados, hogar demo y pulido AdminLTE; requiere migraciones 007/008 y pruebas funcionales en el hosting.
- Página pública en español con metadatos SEO, sitemap y marcado estructurado; áreas de cuenta excluidas del índice.

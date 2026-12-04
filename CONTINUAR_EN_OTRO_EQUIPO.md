# Continuar "Mi Finanzas" en otro equipo

## 1. Contexto

- Aplicación PHP 8.3 + MySQL 8, sin framework, con AdminLTE 4.10 (tema claro forzado).
- No hay PHP local: todo se sube al hosting y se prueba en <https://finanzas.jodamuover.com/>.
- Repositorio: <https://github.com/jodamu/primera_subida>.
- **Todo el trabajo de las Fases 6–8 está en la rama `face-nueva`, no en `master`.** `master` solo llega a la Fase 5.
- Servidor: usuario SSH `jodamuover-finanzas`, ruta `/home/jodamuover-finanzas/htdocs/finanzas.jodamuover.com`.
- Las credenciales de BD van en `.env` (no se versiona; plantilla en `.env.example`). No las pegues en chats ni commits.

## 2. Preparar el nuevo equipo

```powershell
git clone https://github.com/jodamu/primera_subida.git finanzas
cd finanzas
git checkout face-nueva
git pull
```

1. Copia `.env.example` a `.env` y completa los valores (o copia el `.env` del equipo anterior por un canal seguro).
2. Abre la carpeta en VS Code con Copilot. Puedes pedirle: "lee `CONTINUAR_EN_OTRO_EQUIPO.md` y `README.md` y continúa".
3. Opcional: instala PHP 8.3 y Composer para ejecutar `php -l` y `vendor/bin/phpunit` en local.
   Sin PHP, toda la validación se hace en el hosting.

> Si este archivo aún no está en `face-nueva`, haz `git add CONTINUAR_EN_OTRO_EQUIPO.md`, commit y push antes de cambiar de equipo.

## 3. Qué está hecho (en código)

| Fase | Contenido |
|------|-----------|
| 1 | Estructura, PDO, registro/login, límites de intentos, hogares e invitaciones |
| 2 | Cuentas y motor de movimientos |
| 3 | Tarjetas/deudas, informes, verificación y recuperación por correo, roles |
| 4 | Configuración financiera por espacio, presupuestos, metas, importación CSV, recordatorios |
| 5 | Flujo de caja, movimientos recurrentes, exportación CSV/PDF, respaldo JSON |
| 6 | Proyección, plan de deudas y alertas |
| 7 | Seguimiento de deudas, tendencias, herramientas de datos |
| 8 | Categorías propias, multi-moneda y tasas, adjuntos, notificaciones por correo, hogar demo, pulido AdminLTE |

Además: SEO (metadatos, `robots.txt`, `sitemap.xml`), menú lateral AdminLTE, rediseño del panel de inicio
y corrección del error de `render_page`. Ahora usa `$viewData`, así que las vistas con `$data`
(Presupuestos, Metas, Categorías) ya no muestran warnings.

Migraciones: `001` a `008` en `database/migrations/`. Las migraciones 006, 007 y 008 pueden estar pendientes en el servidor.

## 4. Qué falta (validación en el hosting)

Nada de las fases 6–8 se ha ejecutado con PHP. Orden recomendado por SSH como `jodamuover-finanzas`:

```bash
cd /home/jodamuover-finanzas/htdocs/finanzas.jodamuover.com

# 1. Sintaxis (ajusta la lista; o recorre todos los .php)
find . -path ./vendor -prune -o -name '*.php' -print0 | xargs -0 -n1 php -l | grep -v 'No syntax errors'

# 2. Migraciones (detente ante un error y no repitas una migración parcial a ciegas)
php bin/migrate.php

# 3. Comprobación de instalación (debe mostrar [OK] en fases 3 a 8)
php bin/check-install.php
```

Después prueba en el navegador (Ctrl+F5):

1. Panel de inicio: sin warnings y con tema claro.
2. Presupuestos, Metas y Categorías: sin warnings de `Undefined array key`.
3. Crear datos de demostración. Esperados según el README: COP 4.605.000, USD 550, EUR 245, deuda 450.000, meta 250.000.
4. Categorías propias: aislamiento por espacio.
5. Monedas y tasas.
6. Adjuntos: subir y descargar. Revisa `upload_max_filesize` y `post_max_size` en el panel PHP.
7. Correos (SMTP).
8. Cron de recordatorios: `php bin/send-reminders.php`.

Si Nginx sirve el sitio (no Apache), el `.htaccess` no aplica. Hay que bloquear `app`, `bin`, `config`, `database`, `storage`
y `vendor`. Ver la sección "Fase 8" del `README.md`.

### Pendiente conocido: Composer en el servidor

- `composer.lock` no incluye `symfony/mailer` y `composer.lock`/`vendor` pertenecen a `root`.
- No ejecutes Composer como root. Un administrador con root debe devolver la propiedad:
  `chown -R jodamuover-finanzas:jodamuover-finanzas composer.lock vendor`.
- Después, como `jodamuover-finanzas`:
  `composer update symfony/mailer --with-dependencies --no-dev --optimize-autoloader`.
- Alternativa: ejecutar `composer update` en un equipo con PHP y subir `composer.lock` y `vendor/`.

## 5. Trabajo opcional siguiente

- Aplicar el mismo pulido visual (como el panel) a cuentas, movimientos, deudas, informes y configuración.
- Ejecutar PHPUnit (`tests/Unit`, incluido `CategorySpaceTest` y `DebtPayoffCalculatorTest`) cuando haya PHP disponible.
- Actualizar la sección "Estado" del `README.md` con lo que se valide en el hosting.

## 6. Notas técnicas importantes

- AdminLTE: `<html data-bs-theme="light" data-lte-color-mode="off">` evita que el modo oscuro del sistema rompa el diseño.
- CSP `default-src 'self'` sin `connect-src`: no se puede usar `fetch` a CDNs. Los scripts llevan nonce. Los gráficos son CSS/`<progress>`.
- `render_page` en `index.php` usa `extract(..., EXTR_SKIP)`: ningún parámetro o variable local de la función debe llamarse igual que una clave de vista.
- El migrador divide por `;` al final de línea, no es transaccional y los `ALTER` no son idempotentes.
- Los adjuntos viven en `storage/attachments` y solo se descargan por `/attachments/download`.
- Los dispositivos no necesitan estado local de Copilot: este archivo y el `README.md` contienen el contexto necesario.

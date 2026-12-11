# Preparación para producción

## Requisitos y alojamiento

Estimaciones al 11 de diciembre de 2026, sujetas a disponibilidad, región, impuestos y renovación. La arquitectura propuesta usa un VPS Linux x86-64 con Caddy, PHP-FPM, un programador, un proceso de cola de PostgreSQL y Python local. Para el primer entorno usa 2 vCPU, 4 GiB y 60–80 GiB de SSD como punto de partida. Considera 8 GiB si conviven PostgreSQL, Vite y el entrenamiento en la máquina. Mide CPU, RAM, disco y latencia desde Perú antes de decidir la región y el tamaño final.

| Alternativa | Costo base mensual | Operación |
| --- | --- | --- |
| DigitalOcean Basic de 4 GiB | **US$24**, o **US$29** con Spaces Standard para copias separadas | Laravel, PostgreSQL y Python en un VPS. El equipo administra el sistema y PostgreSQL. [Droplets](https://www.digitalocean.com/pricing/droplets) · [Spaces](https://docs.digitalocean.com/products/spaces/details/pricing/) |
| DigitalOcean con PostgreSQL administrado | **Desde US$44** con Droplet de 4 GiB, PostgreSQL de US$15 y Spaces de US$5 | La base del precio es un nodo. Si se requiere una base de alta disponibilidad, el precio de PostgreSQL parte de dos nodos de US$30, con un total indicativo de **US$89**. El proceso Python permanece en el VPS. [PostgreSQL administrado](https://docs.digitalocean.com/products/databases/postgresql/details/pricing/) · [Droplets](https://www.digitalocean.com/pricing/droplets) · [Spaces](https://docs.digitalocean.com/products/spaces/details/pricing/) |
| OVHcloud VPS-2 de 8 GB | **Desde US$8.50** | PHP, PostgreSQL y Python en un VPS. La oferta publicada incluye una copia diaria del VPS que cubre las 24 horas previas. Mantén también copias lógicas separadas. Confirma región y tarifa de renovación. [OVHcloud VPS](https://www.ovhcloud.com/en/vps/) |
| Hetzner CX33 de 8 GB | **€8.49** como referencia europea, más IPv4 e impuestos cuando correspondan | Los tres componentes caben en una instancia. La ficha consultada marcaba el plan sin disponibilidad. Evalúa latencia desde Perú y consulta existencias antes de elegirlo. [Tarifas por región](https://docs.hetzner.com/general/infrastructure-and-availability/price-adjustment/) · [Disponibilidad CX33](https://www.hetzner.com/cloud/cost-optimized/) |

El presupuesto incorpora por separado el dominio y el correo SMTP. Como referencia, el registrador consultado publica **US$11.17/año** para un `.com`. El costo SMTP queda por cotizar con el proveedor y el volumen elegidos. También queda por medir el almacenamiento de copias después de definir la retención. TLS automático con Caddy evita comprar un certificado público para esta arquitectura. [Precio de dominios](https://pricing.registrar.cloudflare.com/) · [HTTPS automático en Caddy](https://caddyserver.com/docs/automatic-https).

## Preparación del servidor autorizado

Usa una distribución con soporte para PHP 8.4, PostgreSQL 17 y Python 3.13. Debian 13 x86-64 es la referencia de las plantillas. Node.js 24 se usa en la máquina que compila. Configura un usuario sin privilegios `artesania`, el usuario de servicio `caddy` y un rol PostgreSQL propio dueño de la base, sin superusuario. Mantén PostgreSQL en loopback o en una red privada. Si la base es administrada, usa el hostname del servicio con el modo TLS y la CA indicados por el proveedor, preferiblemente con verificación del nombre del servidor. [Versiones en Debian 13](https://www.debian.org/releases/trixie/release-notes/whats-new.en.html).

1. Prepara `/srv/artesania/releases`, `/srv/artesania/shared/storage`, `/srv/artesania/private` y `/srv/artesania/backups`. Cada versión vive en un directorio bajo `releases`. `/srv/artesania/app` apunta a la versión activa. Enlaza el `storage` de cada versión a la ubicación compartida y su `.env` a un archivo privado persistente. Crea `storage/app/private`, `storage/framework/cache/data`, `storage/framework/sessions`, `storage/framework/views`, `storage/logs` y `bootstrap/cache` con escritura para el usuario de PHP. Usa acceso restringido para el archivo de entorno y los respaldos. Da a Caddy permiso de lectura sobre `public` y permiso de paso en sus directorios padres.
2. Clona la revisión aprobada. Usa [.env.production.example](../.env.production.example) para crear el `.env` privado. Ajusta `APP_URL` al HTTPS canónico, mantén `APP_DEBUG=false`, `APP_INDEX_STOREFRONT=false`, `ARTESANIA_DEMO=false` y `MP_SANDBOX_ENABLED=false`. Genera `APP_KEY` únicamente en la primera instalación, después de instalar Composer y antes de compilar con Vite. Conserva la misma clave entre versiones y en una copia cifrada separada. Configura SMTP con las credenciales previamente autorizadas.
3. Prepara el entorno predictivo y los archivos de aplicación como el usuario del proyecto. Ejecuta las migraciones sobre una base confirmada y con un respaldo verificado si ya contiene datos.

```sh
python3 -m venv /srv/artesania/venv
/srv/artesania/venv/bin/python -m pip install --only-binary=:all: -r analytics/requirements.lock
/srv/artesania/venv/bin/python -m pip check

composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
# Solo en la primera instalación con APP_KEY vacío, antes de npm run build.
# php artisan key:generate --force
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan schedule:list
```

Ejecuta el seeder de administrador solo con sus variables privadas. La compilación coloca las fuentes y el resto de recursos en `public/build`. En la primera compilación Vite obtiene Instrument Sans desde Bunny Fonts si la fuente aún no está en caché. Conserva `public/build`, `vendor` y los archivos de bloqueo en el artefacto de la versión, según corresponda. `node_modules` se requiere en la máquina de compilación. El perfil de referencia sirve metadatos desde Laravel y desactiva el proceso SSR. [Despliegue y cachés de Laravel](https://laravel.com/docs/13.x/deployment).

### HTTPS, tareas y puesta en servicio

- Configura `ARTESANIA_DOMAIN` y `ARTESANIA_WWW` en el entorno de Caddy o sustituye los dos dominios de ejemplo en [Caddyfile](Caddyfile). Haz que los registros A y, cuando haya IPv6 configurada, AAAA lleguen al servidor. Permite HTTP y HTTPS en 80 y 443. El dominio alternativo redirige al canónico. PHP acepta el hostname configurado en `APP_URL` en producción. Si hay un proxy adicional, conserva el host y configura explícitamente la confianza para su IP antes de habilitar tráfico. Valida Caddy con `caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile` y PHP-FPM con `php-fpm8.4 -t`. [HTTPS en Caddy](https://caddyserver.com/docs/automatic-https) · [PHP-FPM con Caddy](https://caddyserver.com/docs/caddyfile/directives/php_fastcgi).
- Instala [el pool PHP-FPM](artesania-fpm.conf) y [los ajustes de PHP](php-production.ini) para el entorno FPM. El pool limita los procesos concurrentes. Ajusta el límite según la memoria observada. Los nombres con huella en `public/build/assets` reciben caché inmutable y los recursos admitidos se comprimen. Mantén el stock, la sesión y el checkout servidos por Laravel y PostgreSQL. Recarga PHP-FPM tras cambiar la versión o configuración porque OPcache conserva el bytecode.
- Instala las unidades de [systemd](systemd). Tras validarlas, habilita `artesania-scheduler.service`, `artesania-queue.service` y `artesania-backup.timer`. El programador ejecuta vencimientos y conciliación cada minuto y el entrenamiento a las 04:15 de Lima. La cola de PostgreSQL procesa correo y tareas generales bajo supervisión. Conserva `DB_QUEUE_RETRY_AFTER=90` por encima de los 45 segundos del trabajador. Consulta `systemctl list-timers artesania-backup.timer`, `journalctl -u artesania-scheduler -u artesania-queue -u artesania-backup` y `php artisan queue:failed`. Si eliges cron con `schedule:run`, úsalo como único programador. [Laravel · Programación](https://laravel.com/docs/13.x/scheduling) · [Laravel · Colas](https://laravel.com/docs/13.x/queues).
- Comprueba `/up`, la redirección HTTP a HTTPS, certificado y renovación, cookie segura, autenticación, recursos de Vite, acceso a medios privados, cola y registros. Activa `APP_INDEX_STOREFRONT=true` tras la autorización pública, regenera la caché y comprueba `/robots.txt` y `/sitemap.xml` en el dominio. El mapa recoge portada, catálogo, negocio y fichas activas. Para catálogos que se acerquen a 50 000 URL, se requiere dividirlo en un índice de sitemaps. [Google Search Central · Sitemaps](https://developers.google.com/search/docs/crawling-indexing/sitemaps/build-sitemap).

Para una actualización con ventana de mantenimiento, ejecuta `php artisan down --render=errors.503 --retry=120`. El HTML se puede servir sin la base ni la compilación. Detén limpiamente el programador y la cola si la actualización cambia tareas o esquema. Compila y verifica la versión candidata, toma un respaldo, enlaza la versión aprobada, migra, ejecuta `php artisan optimize` y recarga PHP-FPM. Reinicia los servicios, verifica el arranque bajo acceso controlado y ejecuta `php artisan up`. Si el esquema es compatible, se puede volver al enlace de la versión anterior y recargar los procesos. Si hubo cambios incompatibles o pérdida de datos, aplica el procedimiento de recuperación y valida los cambios más recientes antes de abrir tráfico.

## Respaldo y restauración

La unidad de respaldo corre cada día a las 03:00 de Lima. Crea un volcado lógico consistente, un archivo con las fotografías, publicaciones y logotipo privados, y un manifiesto SHA-256. El directorio final se publica cuando el volcado y los medios están completos. Los cambios de medios durante la captura cancelan esa copia. Revisa el servicio y vuelve a ejecutarlo en una ventana de baja actividad si falla. El objetivo inicial es una pérdida de hasta 24 horas con copias diarias exitosas. Mide el tiempo de restauración con datos representativos antes de fijar el objetivo de recuperación. [PostgreSQL · pg_dump](https://www.postgresql.org/docs/17/app-pgdump.html).

Crea `/srv/artesania/private/backup.env` con `PGHOST`, `PGPORT`, `PGDATABASE`, `PGUSER` y `PGPASSFILE`. Guarda las contraseñas en el archivo de PostgreSQL apuntado por `PGPASSFILE`, con permiso `0600` y fuera del repositorio. Para base remota, incluye también la configuración TLS. Cada paquete completo puede copiarse cifrado a un destino externo autorizado. Define retención de referencia de 7 copias diarias, 4 semanales y 3 mensuales en ese destino. Conserva espacio para dos copias locales mientras se valida la rotación y protege la clave de cifrado por separado. La plantilla programa la copia lógica local. La transferencia y retención externas dependen del destino que se apruebe.

Para recuperar, usa un paquete de origen confiable y una instancia aislada. Crea una base vacía bajo el usuario de restauración. Indica un directorio de medios que todavía no exista y usa la misma versión mayor de PostgreSQL o una compatible. El comando valida las sumas y los miembros del archivo, y restaura la base en una sola transacción. [PostgreSQL · pg_restore](https://www.postgresql.org/docs/17/app-pgrestore.html).

```sh
python3 -I -B deploy/backup.py restore \
  --bundle /srv/artesania/backups/PAQUETE \
  --database artesania_recuperacion \
  --media /srv/artesania/recuperacion/medios
```

Arranca una copia aislada con la base recuperada, la clave original y el directorio privado restaurado. Mantén apagados pagos y envíos externos de correo durante el ensayo. Compara usuarios, catálogo, pedidos, movimientos, fotos y logotipo. Revisa migraciones pendientes, trabajos en cola y conciliaciones antes de dirigir tráfico. Los requisitos, la clave, los archivos de entorno y la configuración del servidor se recuperan por separado. Los modelos predictivos se regeneran desde el historial restaurado.

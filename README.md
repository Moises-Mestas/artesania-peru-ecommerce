# Artesanía Perú · v1.0.0

Tienda de artesanías con Laravel 13, React 19, TypeScript, Inertia, Tailwind y PostgreSQL. Incluye catálogo, inventario, carrito, pedidos, pagos de prueba, administración y análisis predictivo con Python.

## Requisitos

- PHP 8.4 con Composer 2. Activa PDO PostgreSQL, OpenSSL, mbstring, fileinfo, cURL, XML, XMLWriter y las demás extensiones que indica `composer check-platform-reqs`. En Linux habilita OPcache y PCNTL para PHP-FPM y la cola, respectivamente.
- Node.js 24 LTS y npm para compilar. PostgreSQL 17 con sus clientes y Python 3.13 con `venv` para el pronóstico y las copias.
- Git y acceso a los registros de dependencias durante la primera instalación. Composer, npm y pip usan sus archivos de bloqueo. Los recursos compilados, secretos, archivos de clientes, datos y herramientas locales viven fuera de Git.

## Instalación y ejecución local en Windows

Clona el repositorio en `D:\VACACIONES2027\ARTESANIA_ECOMMERCE` cuando la ruta esté libre. Si ya trabajas en esa carpeta, usa esa copia. Los [scripts del proyecto](scripts) aíslan el almacenamiento local dentro de la raíz. Comprueba las versiones y las rutas antes de preparar herramientas o ejecutar procesos.

Desde Windows PowerShell, en el directorio del proyecto, ejecuta los scripts de instalación y preparación de PostgreSQL únicamente si faltan las herramientas o el clúster local.

```powershell
. .\scripts\Entorno-Local.ps1
Set-LocalEnvironment
.\scripts\Instalar-Herramientas.ps1
.\scripts\Preparar-PostgreSQL.ps1
Start-LocalPostgres
.\scripts\Verificar-Entorno.ps1

if (-not (Test-Path -LiteralPath '.env')) { Copy-Item -LiteralPath '.env.example' -Destination '.env' }
Invoke-LocalCommand $phpExe @('-c', $phpIni, $composerPhar, 'install', '--no-interaction')
if (Select-String -LiteralPath '.env' -Pattern '^APP_KEY=\s*$' -Quiet) {
    Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'key:generate')
}
Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'migrate', '--no-interaction')
Invoke-LocalCommand $nodeExe @($npmCli, 'ci')
Invoke-LocalCommand $nodeExe @($npmCli, 'run', 'build')
```

Mantén `MP_SANDBOX_ENABLED=false` durante la instalación y usa `MAIL_MAILER=log` para pruebas locales. El correo local puede registrar enlaces de acceso. Protege esos registros. Para el administrador inicial usa `artisan db:seed --class=InitialAdministratorSeeder` con los valores privados `INITIAL_ADMIN_EMAIL` e `INITIAL_ADMIN_PASSWORD` en el entorno del proceso. Retíralos al finalizar. [Preparación de credenciales externas](PLAN_TECNICO.md#etapa-13--validación-externa-de-mercado-pago-y-smtp).

`scripts\Preparar-Analitica.ps1` prepara el Python portátil cuando aún no está configurado.

## Iniciar y detener el sistema principal

En Windows PowerShell abre la raíz del proyecto y ejecuta el script de inicio. La segunda orden abre una sesión que arranca PostgreSQL en `127.0.0.1:5433` y el programador.

```powershell
Set-Location -LiteralPath 'D:\VACACIONES2027\ARTESANIA_ECOMMERCE'
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -NoExit -File .\scripts\Iniciar-Entorno.ps1
```

En la sesión que quedó abierta, inicia la tienda en [http://127.0.0.1:8000](http://127.0.0.1:8000). La consola queda ocupada mientras se ejecuta el servidor.

```powershell
. .\scripts\Entorno-Local.ps1
Set-LocalEnvironment
Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'serve', '--host=127.0.0.1', '--port=8000', '--tries=1', '--no-reload')
```

La opción `--no-reload` conserva las variables del entorno portátil en el proceso HTTP, incluida `PGPASSFILE`. Reinicia el proceso HTTP al cambiar `.env`.

Pulsa **Ctrl+C** en la consola del servidor. Si estás usando la demostración, ejecuta primero su comando de parada. Después ejecuta este comando desde la raíz para detener el programador y PostgreSQL, que comparten ambos entornos.

```powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Detener-Entorno.ps1
```

## Iniciar y detener la demostración

La demostración usa `artesania_demo` y abre [http://127.0.0.1:8001](http://127.0.0.1:8001). Desde la raíz del proyecto ejecuta la primera orden para iniciar y la segunda cuando quieras detenerla.

```powershell
Set-Location -LiteralPath 'D:\VACACIONES2027\ARTESANIA_ECOMMERCE'
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Demostracion.ps1 -Accion Iniciar
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Demostracion.ps1 -Accion Detener
```

La parada conserva los datos y deja disponible el clúster PostgreSQL para la tienda principal. Los usuarios de demostración son `admin-demo@example.test` y `cliente-demo@example.test`. Sus contraseñas están en el archivo privado `_local\demostracion\accesos.json`. [Recorrido de la demostración](PLAN_TECNICO.md#recorrido-de-la-demostración).

### Comprobaciones y mantenimiento local

```powershell
Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'test')
Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'schedule:list')
Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'predictive:train')
Invoke-LocalCommand $nodeExe @($npmCli, 'run', 'types:check')
```

Comprueba que las pruebas apuntan a `artesania_test` antes de ejecutarlas. `predictive:train` trabaja sobre la base configurada y devuelve el número de series con historial insuficiente. Revisa `storage/logs`, los registros operativos de `_local/logs` y `artisan queue:failed` cuando necesites diagnosticar una tarea. [Auditoría y resultados](PLAN_TECNICO.md).

## Despliegue futuro

El [manual de despliegue](deploy/PRODUCCION.md) contiene los requisitos del servidor, la comparación de precios, el orden de instalación, HTTPS, la cola, el programador, los respaldos y la restauración. Las plantillas se encuentran en [deploy](deploy) y [.env.production.example](.env.production.example). Las rutas Linux de ese manual son para el futuro servidor. Las pruebas y los archivos de preparación de este equipo se mantienen en D:.

El [alcance de v1.0.0](PLAN_TECNICO.md#cierre-técnico-de-v100) registra las funcionalidades implementadas y las verificaciones que faltan en servicios externos. La demostración simula transacciones dentro del equipo. La validación con Mercado Pago, SMTP y el futuro alojamiento requiere credenciales o infraestructura autorizadas.

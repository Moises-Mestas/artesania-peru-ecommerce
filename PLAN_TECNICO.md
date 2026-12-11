# Plan técnico de la tienda de artesanías

Inspección del 10 de diciembre de 2026. Alcance funcional en [Planteamiento_Tienda_Artesanias.md](Planteamiento_Tienda_Artesanias.md) y reglas permanentes en [AGENTS.md](AGENTS.md).

## Resultado de la inspección

La raíz del proyecto es **D:\VACACIONES2027\ARTESANIA_ECOMMERCE**. D: es un volumen local NTFS con **179,3 GiB libres** al momento de la inspección. La raíz y su carpeta padre se inspeccionaron sin detectar enlaces ni puntos de unión. El documento de planteamiento era el único archivo del proyecto al comenzar. Windows es de 64 bits y la sesión usa Windows PowerShell 5.1.19041.6456.

| Herramienta | Versión detectada | Ubicación o estado |
| --- | --- | --- |
| PHP | 8.3.11 NTS, x64 | C:\laragon\bin\php. El php.ini de esa distribución declara pdo_pgsql y registra errores y sesiones en C:\laragon\tmp. |
| Composer | 2.7.8 | C:\composer\composer.phar. |
| Instalador de Laravel | 5.8.3 | C:\Users\Usuario\AppData\Roaming\Composer\vendor. El instalador es una herramienta global y el proyecto aún carece de una aplicación Laravel. |
| Node.js | 25.6.1 | C:\Program Files\nodejs. |
| npm | 11.9.0 y 11.4.2 | Copia incluida con Node.js y copia en AppData\Roaming, respectivamente. Se verificaron los manifiestos de ambas copias. |
| pnpm | 12.16.1 | C:\Users\Usuario\AppData\Roaming\npm. |
| Git | 2.47.0.windows.2 | C:\Program Files\Git. |
| PostgreSQL | 16.4, distribución 16.4-1 | C:\Program Files\PostgreSQL\16. Binarios fuera de PATH. El servicio postgresql-x64-16 está activo y tiene configurado C:\Program Files\PostgreSQL\16\data. Se observaron escuchas en el puerto 5432. |

Se obtuvieron las versiones mediante metadatos de archivos, manifiestos, el archivo de Composer y el registro de la instalación de PostgreSQL. No se ejecutaron los gestores ni se abrió una conexión a PostgreSQL.

TEMP y TMP apuntan a C:\Users\Usuario\AppData\Local\Temp. APPDATA y LOCALAPPDATA también apuntan a C:. En la sesión de inspección no se observaron variables de redirección de Composer, npm o PostgreSQL. Existe la carpeta de caché predeterminada de npm en AppData\Local y el directorio de usuario de Composer en AppData\Roaming. El alcance de lectura de la inspección no establece qué rutas tomarían los procesos secundarios. Las instalaciones detectadas requieren un entorno aislado antes de usarlas para el proyecto. [Configuración de npm](https://docs.npmjs.com/cli/v11/using-npm/config/) · [Configuración de Composer](https://getcomposer.org/doc/06-config.md).

## Entorno de desarrollo propuesto

Todas las rutas de la tabla son relativas a **D:\VACACIONES2027\ARTESANIA_ECOMMERCE**. Los directorios son propuestos y se crearán cuando se autorice la etapa de preparación.

| Ruta | Contenido |
| --- | --- |
| _local\tools\php, _local\tools\composer, _local\tools\node, _local\tools\git, _local\tools\postgresql | Binarios y archivos de ejecución aislados. |
| _local\downloads, _local\staging | Archivos de distribución verificados y área de preparación para generar el esqueleto en una carpeta vacía. |
| _local\config, _local\cache, _local\tmp | Configuración por herramienta, archivos de usuario de Composer y npm, cachés y temporales. |
| _local\postgresql\data, _local\postgresql\logs, _local\backups | Clúster, archivos de configuración del clúster, registros y copias de respaldo. |
| vendor, node_modules, storage, bootstrap\cache, public\build | Dependencias, archivos de trabajo de Laravel y salida de Vite. |

- **PHP y Laravel.** Usar Laravel 13 con un parche vigente de PHP 8.4 NTS x64 y Composer 2 actualizado. Usar el kit oficial React de Laravel como base para React 19, TypeScript, Inertia.js y Tailwind CSS. Fijar la revisión del kit y conservar los archivos de bloqueo. Preparar un php.ini local y verificar pdo_pgsql, las extensiones de Laravel, las rutas de módulos, los temporales de PHP y de carga, las sesiones y el registro de errores. [Requisitos de Laravel](https://laravel.com/docs/13.x/deployment) · [Kit de React](https://laravel.com/docs/13.x/starter-kits) · [PHP para Windows](https://windows.php.net/download/).
- **Node.js y Git.** Usar Node.js 24 LTS x64 con npm y Git portátil. Resolver sus binarios por ruta y comprobar las versiones efectivas de Node.js y npm, ya que el lanzador de npm puede delegar en otra copia según el prefijo. Usar la huella del proveedor o su firma donde esté disponible para verificar los paquetes antes de ejecutarlos. [Ciclo de soporte de Node.js](https://nodejs.org/en/about/previous-releases) · [Git para Windows](https://git-scm.com/install/windows).
- **Aislamiento por proceso.** Antes de la primera descarga, validar sus destinos y los temporales del mecanismo de descarga. Configurar TEMP y TMP, COMPOSER_HOME y COMPOSER_CACHE_DIR, y el data-dir de Composer. Fijar cache, logs-dir, prefix, userconfig y globalconfig de npm, además de la configuración de Git mediante GIT_CONFIG_GLOBAL y la desactivación de la configuración del sistema con GIT_CONFIG_NOSYSTEM. Verificar la configuración efectiva en D: antes de habilitar scripts de instalación y compilación. Si algún binario requiere un instalador o un componente del sistema que escriba en C:, interrumpir esa operación e informar. Los permisos observados de la raíz incluyen modificación para Usuarios autentificados. Antes de guardar ejecutables, secretos o datos, aplicar permisos locales adecuados a los directorios sensibles y comprobar a qué cuentas dan acceso. [CLI de Composer](https://getcomposer.org/doc/03-cli.md#environment-variables) · [Configuración de Composer](https://getcomposer.org/doc/06-config.md) · [Configuración de npm](https://docs.npmjs.com/cli/v11/using-npm/config/) · [Configuración de Git](https://git-scm.com/docs/git).
- **PostgreSQL.** Probar una distribución ZIP x64 de PostgreSQL 17 con un parche vigente. Inicializar un clúster dedicado con los binarios en D: y arrancarlo localmente con pg_ctl y el registro en D:. Usar 127.0.0.1 y tomar 5433 como puerto candidato, previa comprobación de disponibilidad. Crear bases independientes para desarrollo y pruebas y un rol de aplicación sin privilegios de superusuario. Verificar data_directory, config_file, hba_file y el destino del registro. Si hacen falta credenciales de cliente en archivo, fijar PGPASSFILE en D: y protegerlo con permisos adecuados. Validar una conexión y una consulta con pdo_pgsql, y más adelante una restauración de prueba en D:. [Binarios ZIP para Windows](https://www.postgresql.org/download/windows/) · [Soporte de versiones](https://www.postgresql.org/support/versioning/) · [pg_ctl](https://www.postgresql.org/docs/17/app-pg-ctl.html).

## Arquitectura propuesta

Un proyecto Laravel con rutas, autenticación, autorización, validación y acceso a datos en el servidor. Inertia renderizará páginas React y TypeScript con Vite, con vistas diferenciadas para la tienda y el panel. PostgreSQL almacenará los datos operativos y Laravel administrará las fotografías y sus referencias. La tienda inicial usará el mismo catálogo que administra el equipo del negocio.

El modelo de compra guardará el SKU, la descripción, la cantidad y el precio de cada artículo en el momento del pedido. Los importes en PEN se representarán en céntimos enteros y se calcularán en el servidor. Las reservas de stock y su liberación se harán en transacciones, con restricciones y bloqueo de las filas de existencias. Los intentos de pago tendrán su propio estado. La aprobación verificada del proveedor, las notificaciones repetidas y las cancelaciones se procesarán de forma idempotente. La integración evitará almacenar datos de tarjeta y comenzará con el entorno de pruebas del proveedor.

## Etapas y criterios de verificación

| Etapa | Entrega | Criterio de cierre |
| --- | --- | --- |
| 0. Inspección y plan | Inventario, mapa de rutas y reglas permanentes | Versiones y ubicaciones registradas, con las escrituras potenciales en C: identificadas. |
| 1. Entorno en D: | Preparar herramientas locales, configuración de procesos y PostgreSQL aislado | Versiones verificadas por ejecución, rutas efectivas en D:, conexión por pdo_pgsql, datos y registros confirmados en D: y réplica del procedimiento documentada. |
| 2. Base y acceso | Crear el esqueleto, integrar PostgreSQL y configurar autenticación, perfiles y permisos de cliente y administrador | Migraciones en la base de pruebas, compilación y chequeo de tipos correctos. Pruebas de acceso al panel y a recursos de otros clientes. |
| 3. Catálogo, inventario y tienda pública | Categorías, productos, variantes, imágenes, movimientos y alertas de stock, búsqueda, filtros, favoritos y publicaciones | Un cambio desde el panel se refleja según las reglas de publicación. SKU único, historial de stock trazable y protección frente al stock negativo. |
| 4. Carrito, pedidos y entrega | Carrito, cotización y modalidades de envío o recojo, pedido, reserva y vencimiento de stock, historial y cancelaciones | Precios y disponibilidad recalculados en el servidor. Pruebas de concurrencia, cambios de precio e historial del pedido. |
| 5. Pagos | Integración en el entorno de pruebas, confirmaciones, conciliación y reembolsos | Casos aprobados, rechazados, repetidos o tardíos sin duplicar cobros ni movimientos. Conciliación por referencia e importe. |
| 6. Operación y lanzamiento | Gestión de clientes y pedidos, configuración comercial, reportes, pruebas integrales y validación de respaldos | Reportes conciliados con pagos confirmados, restauración probada y recorridos completos en móvil y escritorio. |

Quedan por definir la identidad comercial, las zonas y tarifas de envío, las condiciones de recojo, si el visitante puede completar la compra sin registrarse y los plazos de reserva, cancelación y devolución. La elección de pasarela queda pendiente hasta conocer las opciones de afiliación del negocio y los medios de pago que ofrecerá, incluido Yape si corresponde.

## Resultado de la etapa 1

Verificación realizada el 10 de diciembre de 2026 en Windows PowerShell 5.1. Las herramientas se extrajeron o copiaron en **_local\tools** después de comprobar las cinco huellas SHA-256 publicadas.

| Herramienta | Versión verificada |
| --- | --- |
| PHP NTS x64 | 8.4.28 |
| Composer | 2.11.4 |
| Node.js LTS y npm | 24.24.0 y 11.21.3 |
| MinGit x64 | 2.56.1.windows.2 |
| PostgreSQL x64 | 17.12, distribución EDB 17.12-4 |

Descargas oficiales usadas. [PHP para Windows](https://downloads.php.net/~windows/releases/) · [Composer](https://getcomposer.org/download/) · [Node.js 24.24.0](https://nodejs.org/en/download/archive/v24.24.0) · [MinGit](https://github.com/git-for-windows/git/releases/tag/v2.56.1.windows.2) · [EDB PostgreSQL](https://www.enterprisedb.com/download-postgresql-binaries).

### Uso diario

Desde la raíz del proyecto, abre una sesión de PowerShell con el entorno local activo.

~~~powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -NoExit -File .\scripts\Iniciar-Entorno.ps1
~~~

En esa sesión puedes verificar la configuración y detener el clúster.

~~~powershell
.\scripts\Verificar-Entorno.ps1
.\scripts\Detener-Entorno.ps1
~~~

Las variables del entorno tienen alcance de proceso. Cierra esa sesión para volver a usar el entorno de tu terminal habitual. El clúster validado quedó detenido y el puerto 5433 quedó libre. El servicio previo de PostgreSQL siguió escuchando en el 5432. Durante la preparación, el sandbox de Codex impidió que pg_ctl creara el proceso de Windows. El ciclo completo se verificó fuera del sandbox tras autorizar esa operación.

### Resultados comprobados

- TEMP, TMP y el temporal de .NET resuelven en **_local\tmp**. Se verificaron los temporales de carga, una sesión PHP y una escritura en el registro de errores.
- Composer usa **_local\config\composer** y **_local\cache\composer**. npm usa **_local\config\npm**, **_local\cache\npm** y **_local\logs\npm**. Git usa la configuración de **_local\config\git**. **_local** tiene permisos de Windows restringidos.
- El clúster escucha en **127.0.0.1:5433** con autenticación SCRAM. Los parámetros efectivos de datos y configuración apuntan a **_local\postgresql\data**. PostgreSQL genera sus registros en **_local\postgresql\logs**.
- Se comprobó una conexión PDO y una escritura revertida en cada base, **artesania** y **artesania_test**, mediante el rol **artesania_app** sin privilegios administrativos. Las credenciales generadas residen en **_local\config\postgresql**.
- Git confirmó las exclusiones de **.gitignore** para herramientas, cachés, dependencias y credenciales. La plantilla **.env.example** sigue siendo versionable.

Para preparar este entorno en una copia limpia del proyecto en la misma ruta, ejecuta primero **scripts\Instalar-Herramientas.ps1** y después **scripts\Preparar-PostgreSQL.ps1** desde una sesión de PowerShell con política RemoteSigned. La primera operación requiere acceso HTTPS a los proveedores y la segunda inicializa el clúster y crea las bases. Completa la comprobación con **scripts\Verificar-Entorno.ps1**.

## Resultado de la etapa 2 · aplicación base

Base instalada el 10 de diciembre de 2026 desde el [starter kit oficial de Laravel para React](https://github.com/laravel/react-starter-kit/tree/528c23be248f19a316048a1f8fbe3f74d6c73807), revisión 528c23be248f19a316048a1f8fbe3f74d6c73807. La aplicación usa Laravel 13.46.0, React 19.3.1, Inertia.js 3.11.0, TypeScript 5.9.3 y Tailwind CSS 4.3.5. Composer y npm generaron sus respectivos archivos de bloqueo. El kit conserva sus pantallas y código de aplicación originales.

- **Desarrollo.** Laravel verificó la conexión a **artesania** con **artesania_app** y el puerto **5433**, y aplicó las cinco migraciones del kit. La clave de aplicación se generó en el archivo privado .env. PostgreSQL obtiene la credencial de PGPASSFILE, configurado por la sesión portátil.
- **Pruebas.** Las cinco migraciones se verificaron también en **artesania_test**. Las 42 pruebas de PHPUnit pasaron con 147 aserciones. La comprobación de tipos de TypeScript pasó. El flujo de CI de la plantilla mantiene SQLite para sus ejecuciones independientes.
- **Compilación.** Vite generó JavaScript, CSS y la tipografía original en **public\build**. La comprobación de requisitos de plataforma de Composer pasó. Las rutas efectivas de dependencias, cachés, temporales y almacenamiento se verificaron dentro de la raíz en D:.
- **HTTP.** La portada, el endpoint de salud, el inicio de sesión y los recursos compilados devolvieron HTTP 200 en **http://localhost:8000**. La ruta de panel redirigió al inicio de sesión para un visitante.
- **Git.** Los dos archivos de bloqueo y el ejemplo de entorno son versionables. El entorno privado, las dependencias regenerables, la salida de compilación y los directorios locales están excluidos.

Para volver a ejecutar la aplicación cuando el puerto esté libre, usa la sesión portátil descrita en la etapa 1 y ejecuta:

~~~powershell
php artisan serve --host=127.0.0.1 --port=8000
~~~

En una sesión portátil con PostgreSQL activo, ejecuta **php artisan test** para validar **artesania_test**. El comando **npm.cmd run types:check** comprueba los tipos. Para reinstalar las dependencias frontend desde el bloqueo, usa **npm.cmd ci --ignore-scripts**. **npm.cmd run build** compila los recursos y puede consultar al proveedor de fuentes del kit cuando la caché está vacía.

## Resultado de la etapa 2 · usuarios y control de acceso

Verificación del 10 de diciembre de 2026. La migración de usuarios agregó el rol obligatorio con el valor inicial **Cliente** para cuentas existentes y nuevas. Los formularios de registro y perfil siguen usando la validación de Fortify y Laravel. La asignación del rol está fuera de los campos editables del perfil y del registro. [Autenticación con Fortify](https://laravel.com/docs/13.x/fortify) · [Autorización de Laravel](https://laravel.com/docs/13.x/authorization).

| Ruta | Acceso |
| --- | --- |
| / | Portada pública de la futura tienda, incluso para visitantes sin sesión. |
| /dashboard | Dirige a la cuenta autenticada y verificada a su panel según el rol. |
| /admin/dashboard | Panel de Administrador protegido por autenticación, verificación de correo y permiso del backend. |
| /cliente/dashboard | Panel de Cliente protegido por autenticación, verificación de correo y permiso del backend. |
| /settings/profile | Perfil de la cuenta en sesión, con edición del nombre y correo. |
| /forgot-password | Solicitud pública de un enlace de recuperación de contraseña. |

### Administrador inicial y recuperación

El administrador de desarrollo es **administrador@artesania.test**. La contraseña inicial se generó con un generador criptográfico y se guardó en **_local\config\cuentas\administrador-inicial.json** bajo permisos restringidos e ignorada por Git. La base conserva el hash. La cuenta se aprovisionó con el correo verificado para el entorno local.

Para aprovisionar un administrador en otro entorno, proporciona **INITIAL_ADMIN_EMAIL** e **INITIAL_ADMIN_PASSWORD** al proceso que ejecuta **php artisan db:seed --class=InitialAdministratorSeeder**. **INITIAL_ADMIN_NAME** es opcional. El seeder exige credenciales explícitas, conserva la contraseña si se repite para el mismo administrador y rechaza un correo que ya corresponda a un cliente. [Seeders de Laravel](https://laravel.com/docs/13.x/seeding).

El transporte de correo local es **log**. Los mensajes de verificación y recuperación se consultan en **storage\logs\laravel.log**. El envío de correos a usuarios requerirá configurar un transporte de correo.

### Verificación

- La migración **2026_12_10_000001_add_role_to_users_table** se confirmó en **artesania** y **artesania_test** de PostgreSQL, en el puerto **5433**.
- Pasaron **48 pruebas de PHPUnit con 213 aserciones**, incluidas las de acceso de visitantes, Administradores y Clientes, las cuentas sin verificar, la asignación de rol y la recuperación de contraseña. TypeScript, Pint y PHPStan también pasaron.
- La compilación generó los recursos separados de la tienda y de cada panel en **public\build**. Se comprobaron las rutas de dependencias, artefactos, almacenamiento y credenciales dentro de D:.
- En **http://localhost:8000** se verificó la portada pública y una sesión real del administrador aprovisionado. Ambas áreas privadas pidieron autenticación a un visitante. Para el administrador, su panel y su perfil devolvieron HTTP 200 y el panel de Cliente devolvió HTTP 403.

## Resultado de la etapa 3 · panel administrativo y catálogo

Verificación del 10 de diciembre de 2026. El panel usa el menú lateral adaptable y muestra cifras de las tablas del catálogo. El Administrador verificado puede gestionar categorías en **/admin/categorias** y productos en **/admin/productos**. El backend protege también la consulta de las fotografías y verifica que cada una pertenezca al producto de la URL.

- Las categorías admiten alta, edición y eliminación cuando están libres de productos. PostgreSQL protege la relación entre categorías y productos.
- Los productos admiten alta, edición y desactivación. El SKU se normaliza a mayúsculas y es único. Los precios en soles se guardan como decimales de dos posiciones y la promoción debe ser menor que el precio normal. El listado busca por nombre o SKU, filtra por categoría, estado y destacado, y pagina en bloques de 15.
- Las fotografías JPG, PNG y WebP se almacenan en **storage\app\private\catalog**. Cada producto admite hasta ocho archivos de 5 MB, con selección de imagen principal y eliminación de fotografías sustituidas. PHP usa temporales dentro de **_local\tmp\php**.
- Las variantes de tamaño, color y material se relacionan con el producto y conservan su identificador al editarse. El inventario podrá referirse al producto o a una variante mediante sus identificadores. El catálogo mantiene únicamente la ficha y sus opciones. La versión de cada ficha evita reemplazar cambios más recientes desde un formulario anterior.

### Verificación

- La migración **2026_12_10_000002_create_catalog_tables** se aplicó en **artesania** y se verificó en **artesania_test**, en PostgreSQL por el puerto **5433**.
- Pasaron **54 pruebas de PHPUnit con 320 aserciones**, incluidas seis pruebas del catálogo sobre permisos, categorías, precios, variantes, fotografías y filtros. Pasaron también PHPStan, el formateo de los archivos modificados, TypeScript y la compilación con Vite. Las seis pruebas de catálogo también pasaron con SQLite en memoria para comprobar el flujo de CI.
- Una sesión real de administrador comprobó que el panel, las categorías, el listado y la creación de productos, junto con sus recursos compilados, devolvieran HTTP 200 en **http://localhost:8000**. Los registros de prueba se usaron en la base de pruebas. El catálogo de desarrollo quedó disponible para registrar los primeros datos del negocio.
- Se comprobaron las rutas de archivos, dependencias y compilación dentro de D:. El servidor portátil se reinició para aplicar los límites de carga.

## Resultado del módulo de inventario

Verificación del 10 de diciembre de 2026. El Administrador verificado accede a **/admin/inventario** desde el menú lateral. La lista busca por nombre o SKU, filtra por categoría y disponibilidad y pagina en bloques de 15. El detalle del producto permite consultar saldos, configurar su mínimo y registrar movimientos.

- PostgreSQL mantiene un saldo físico y reservado por producto simple o por cada variante. El disponible se calcula como físico menos reservado. El stock mínimo se guarda en el producto y se compara con su disponibilidad total. La lista y el panel muestran alerta de stock bajo cuando el saldo positivo es igual o inferior al mínimo, y muestran agotado con saldo disponible cero.
- Las entradas y salidas registran unidades. Los ajustes registran el nuevo conteo físico y guardan su diferencia frente al anterior. El historial conserva fecha, motivo, responsable, cantidades y saldos resultantes. Un identificador de solicitud evita repetir una operación al reenviar el formulario.
- El servicio **ManageStock** agrupa saldos, movimientos y reservas en transacciones. Las operaciones bloquean el producto y su registro de existencias. PostgreSQL impone saldo físico mayor o igual al reservado y saldo reservado mayor o igual a cero. [Bloqueos de PostgreSQL](https://www.postgresql.org/docs/17/explicit-locking.html).
- Los métodos **reserve** y **release** permiten reservar y liberar unidades con una referencia idempotente. Una reserva reduce las unidades disponibles y mantiene el saldo físico. El catálogo conserva las variantes con saldo o historial y exige agotar o ajustar a cero el saldo general antes de pasar a control por variantes.

### Verificación

- La migración **2026_12_10_000003_create_inventory_tables** quedó aplicada en **artesania** y **artesania_test**, en PostgreSQL por el puerto **5433**.
- Pasaron **61 pruebas con 423 aserciones** en PostgreSQL, incluidas las siete del inventario. Las siete también pasaron en SQLite en memoria para comprobar el flujo de CI. Pint, PHPStan, TypeScript y la compilación con Vite pasaron.
- La prueba concurrente en PostgreSQL ejecutó dos salidas de cinco sobre siete unidades. Una pasó, otra fue rechazada y quedaron dos unidades.
- Con una sesión real de administrador, **/admin/dashboard** y **/admin/inventario** devolvieron HTTP 200 con sus recursos compilados. Las rutas de datos de PostgreSQL, temporales y recursos permanecen dentro de D:.

## Resultado de la tienda pública y las publicaciones comerciales

Verificación del 11 de diciembre de 2026. La portada, el catálogo y las fichas públicas usan los registros de PostgreSQL. La interfaz adapta su composición a distintos anchos, usa crema, terracota y marrón y respeta la preferencia de movimiento reducido. La fotografía editorial de la portada muestra el Mercado Artesanal de Písac y se atribuye a H.dav.are. [Fotografía en Wikimedia Commons](https://commons.wikimedia.org/wiki/File:Andean_ponchos_stall_at_the_Mercado_Artesanal_de_Pisac_in_Cusco,_Peru.jpg) · [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/).

- **Tienda.** La portada muestra banners, anuncios y promociones vigentes, categorías con productos activos y secciones reales de novedades, ofertas y destacados. El catálogo busca por nombre o SKU y filtra por categoría, precio efectivo en soles y disponibilidad. La búsqueda de nombres usa la colación Unicode del PostgreSQL local para reconocer mayúsculas acentuadas. La ficha muestra las fotografías del producto, su descripción, el precio, las variantes y el disponible neto de reservas. El registro y el inicio de sesión están accesibles desde la navegación.
- **Publicaciones.** El menú de administración abre **/admin/publicaciones**. Allí se registran y editan banners, anuncios y promociones con título, descripción, imagen, texto alternativo, enlace y posición. Los estados disponibles son borrador, publicado e inactivo. El inicio y el fin se configuran en hora de Lima y la aplicación los persiste en UTC. La tienda aplica la vigencia en cada consulta y vuelve a consultar periódicamente el contenido de la portada abierta.
- **Visibilidad.** Las rutas públicas de fichas y fotos comprueban que el producto esté activo. Las imágenes comerciales verifican que la publicación esté vigente. Las imágenes se guardan en los discos privados del proyecto y las rutas públicas sirven únicamente los archivos correspondientes al registro autorizado.

### Verificación

- **2026_12_10_000004_create_commercial_publications_table** se confirmó en **artesania** y **artesania_test**, en PostgreSQL por el puerto **5433**. En el momento de la comprobación, la base de desarrollo tenía cero productos activos y cero publicaciones registradas. Los escenarios con datos se probaron en la base de pruebas.
- Pasaron **68 pruebas con 587 aserciones** en PostgreSQL. Las siete pruebas de la tienda y publicaciones también pasaron en SQLite en memoria para comprobar el flujo de CI. Pint, PHPStan, TypeScript y la compilación con Vite pasaron.
- La portada, el catálogo filtrado, el registro, el inicio de sesión y la fotografía editorial devolvieron HTTP 200 en **http://localhost:8000**. Una sesión de administrador verificó el listado y el formulario de publicaciones. También se comprobó la respuesta de los recursos compilados de la tienda, la ficha y el panel.
- Los datos de PostgreSQL, las imágenes de productos y publicaciones, los temporales de PHP, las cachés y los recursos compilados resuelven dentro de D:.


## Resultado del proceso de compra

Verificación del 11 de diciembre de 2026. Este módulo conserva el diseño de la tienda pública y el menú lateral de los paneles.

| Ruta | Función |
| --- | --- |
| `/carrito` | Carrito persistente para visitantes y clientes. Permite cambiar cantidades y variantes o quitar una pieza. |
| `/compra` | Resumen para cuentas Cliente, selección de envío o recojo, registro de direcciones y confirmación del pedido. |
| `/cliente/pedidos` | Historial y seguimiento de pedidos propios. El cliente puede cancelar un pedido pendiente. |
| `/admin/pedidos` | Búsqueda por código, filtro por estado y gestión de la preparación, el despacho, el recojo y la entrega. |
| `/admin/entregas` | Alta, edición y activación de modalidades con sus tarifas e instrucciones. |

- El carrito de visitante se identifica con una cookie cifrada de 30 días. La tienda lo combina con el carrito de la cuenta al continuar como cliente.
- El servidor valida la publicación del producto, la variante, la disponibilidad, el precio promocional, la tarifa y la propiedad de la dirección. Calcula los importes en céntimos de sol. Una cotización firmada exige revisar el resumen si cambia el carrito o el precio. El pedido conserva las líneas, los importes, los datos de contacto y la dirección utilizados al confirmarlo.
- Cada pedido comienza pendiente de pago con un código único. La confirmación bloquea el carrito, los productos y las existencias dentro de una transacción de PostgreSQL. Una clave única de checkout hace que los reintentos devuelvan el mismo pedido. [Bloqueos de PostgreSQL](https://www.postgresql.org/docs/17/explicit-locking.html).
- Las reservas duran 30 minutos. Al cancelar o vencer un pedido pendiente se liberan sus unidades. La confirmación manual del Administrador convierte la reserva en una salida de inventario y permite avanzar con la preparación. Los cambios de estado quedan en el historial.
- Los scripts **Iniciar-Entorno.ps1** y **Detener-Entorno.ps1** gestionan el programador local. Este ejecuta **orders:expire** cada minuto y guarda sus registros en **_local\logs**. Laravel usa UTC para la conexión PostgreSQL y presenta las fechas de pedido en la hora de Lima. [Programación de tareas de Laravel](https://laravel.com/docs/13.x/scheduling).

### Verificación

- La migración **2026_12_11_000001_create_purchase_tables** está aplicada en **artesania** y **artesania_test** de PostgreSQL 17.12, por el puerto **5433**. La base de desarrollo quedó sin pedidos ni modalidades activas. Las tarifas e instrucciones de entrega se configuran desde el panel.
- Pasaron **74 pruebas con 701 aserciones** en PostgreSQL y las seis pruebas de compra pasaron también en SQLite en memoria. Pasaron Pint, PHPStan, TypeScript y la compilación de Vite.
- Una verificación con dos procesos en PostgreSQL confirmó que solo uno pudo reservar las últimas unidades. El programador devolvió la disponibilidad al vencer esa reserva. Dos confirmaciones simultáneas del mismo carrito devolvieron el mismo código y generaron un solo pedido y una sola reserva.
- En **http://localhost:8000** se verificaron el carrito público, la solicitud de inicio de sesión para visitantes y el acceso de un Administrador a pedidos y modalidades de entrega. Se verificaron los recursos compilados y las rutas efectivas de temporales, cachés, registros, dependencias, almacenamiento y datos del clúster dentro de la raíz en D:.


## Resultado del módulo de pagos en línea

Verificación del 11 de diciembre de 2026. Se evaluaron las opciones de integración para operar en soles en Perú.

| Pasarela | Experiencia de pago | Validación de la integración |
| --- | --- | --- |
| Mercado Pago | Checkout API con Orders permite integrar el formulario de tarjetas y Yape en la tienda. | Tiene pruebas documentadas para ambos medios, webhooks firmados, consulta de transacciones y claves de idempotencia para crear y reembolsar. [Checkout API](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/overview) · [Notificaciones firmadas](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/notifications) |
| Culqi | Culqi Checkout Custom tokeniza tarjetas y admite Yape con moneda PEN. | Publica casos de prueba de tarjetas y Yape y permite recibir eventos por webhook. [Checkout Custom](https://docs.culqi.com/es/documentacion/checkout/checkout-custom) · [Tarjetas de prueba](https://docs.culqi.com/es/documentacion/pagos-online/tarjetas-de-prueba) · [Webhooks](https://docs.culqi.com/es/documentacion/pagos-online/webhooks) |
| Izipay | Su SDK web ofrece checkout embebido con tarjetas y código Yape. | Publica un entorno sandbox y un servicio de notificaciones para sus integraciones. [SDK web](https://developers.izipay.pe/web-core/) · [Sandbox](https://developers.izipay.pe/) · [Notificaciones](https://developers.izipay.pe/notifications/) |

Se eligió **Mercado Pago Checkout API con Orders**. La integración documenta pruebas por medio de pago y permite consultar desde el servidor la misma orden de pasarela al crearla, recibir una notificación o resolver un reintento. [Pruebas con tarjetas](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/integration-test/cards) · [Pruebas con Yape](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/integration-test/yape) · [Referencia de Orders](https://www.mercadopago.com.pe/developers/es/reference/online-payments/checkout-api/overview).

### Flujo implementado

- El cliente abre el pago desde el detalle de su pedido pendiente. MercadoPago.js tokeniza los datos de tarjeta y el código Yape en el navegador. El backend recibe el token de un solo uso y lo envía al proveedor con el total del pedido en PEN. Los números de tarjeta, CVV, OTP y tokens de pago quedan fuera de la base de datos y de los registros de la aplicación.
- La aplicación registra cada intento y su estado, el importe, la referencia y los identificadores devueltos por el proveedor. Bloquea la fila del pedido antes de crear un intento y reutiliza la referencia como clave de idempotencia. Ante una respuesta incierta, busca por esa referencia antes de permitir otro cobro.
- El webhook **POST /webhooks/mercadopago** verifica el HMAC, la marca de tiempo, el identificador de la orden y el modo de prueba. El backend consulta la orden en Mercado Pago y contrasta la referencia, el vendedor, el país, la moneda, el importe y la acreditación. La verificación sustituye la confirmación manual del módulo de compra. Solo un pago acreditado durante la vigencia confirma el pedido y convierte su reserva en salida de inventario.
- La conciliación se programa cada minuto en **payments:reconcile**. Verifica intentos pendientes, cancela los pagos que siguen abiertos tras vencer o cancelar el pedido y tramita un reembolso total cuando se acredita un pago fuera de vigencia.
- El Administrador puede solicitar el reembolso total desde el detalle del pedido. Las devoluciones parciales informadas por el proveedor se reflejan en el historial. Un reembolso total o en trámite bloquea el avance de la entrega. Las unidades ya descontadas se reincorporan mediante el control de inventario cuando se verifica su devolución física.

### Configuración y verificación

- El checkout externo permanece desactivado de manera predeterminada. **.env.example** documenta **MP_SANDBOX_ENABLED**, **MP_SANDBOX_PUBLIC_KEY**, **MP_SANDBOX_ACCESS_TOKEN**, **MP_SANDBOX_SELLER_ID** y **MP_SANDBOX_WEBHOOK_SECRET**. Las credenciales de prueba corresponden al entorno Prueba de Mercado Pago y se guardan en la **.env** privada de D:. La recepción externa del webhook requiere una URL HTTPS alcanzable en ese mismo entorno. [Credenciales de prueba](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/create-application) · [Configuración de webhooks](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/notifications).
- La migración **2026_12_11_000002_create_payment_attempts_table** se aplicó en **artesania** y **artesania_test** de PostgreSQL 17.12 por el puerto **5433**. **artesania** quedó con cero pagos registrados.
- Pasaron **82 pruebas con 840 aserciones** en PostgreSQL y las **14 pruebas** de compra y pagos también pasaron en SQLite en memoria. Pint, PHPStan, TypeScript y la compilación de Vite pasaron.
- Dos procesos con PostgreSQL solicitaron el pago del mismo pedido simultáneamente. La comprobación registró un solo intento, una sola solicitud simulada a la pasarela y una salida de inventario. Las pruebas usaron respuestas simuladas de la API para aprobar, rechazar, vencer y reembolsar pagos. La prueba de extremo a extremo con Mercado Pago queda pendiente de sus credenciales de prueba y de una URL HTTPS para el webhook.
- Se comprobó en localhost la protección del pago, la desactivación del webhook sin credenciales, la ejecución de la conciliación y los recursos compilados. Los archivos, registros, datos, dependencias y temporales verificados permanecen dentro de D:. No se efectuaron cobros ni se contrataron servicios.


## Resultado de la última etapa funcional

Verificación del 11 de diciembre de 2026. El panel de administración reúne ventas, ingresos, pedidos, inventario, clientes y configuración del negocio.

| Ruta | Función |
| --- | --- |
| `/admin/dashboard` | Indicadores de ventas acreditadas, importe bruto, ingresos netos, reembolsos, pedidos por estado, stock y movimientos. Gráficos por periodo y por producto. |
| `/admin/reportes` | Filtros por fecha, categoría, producto, estado y entorno. Pedidos paginados y exportación CSV con los mismos filtros. |
| `/admin/clientes` | Búsqueda, datos de contacto, historial de pedidos y gestión del nombre y de la libreta de direcciones. |
| `/admin/negocio` | Nombre comercial, logotipo, contactos, ubicación, redes sociales, presentación y políticas. |
| `/negocio`, `/favoritos`, `/cliente/direcciones` | Información comercial pública, favoritos y gestión de direcciones de la cuenta. Las fichas muestran piezas activas de la misma categoría. |

Los reportes aplican los límites de fecha de Lima y guardan fechas de acreditación en UTC. Los pedidos se cuentan por registro y los ingresos por acreditación. El neto resta los reembolsos conocidos en el periodo de la acreditación original y no incluye ajustes por comisiones. El informe predeterminado usa pagos reales y el selector Sandbox muestra las operaciones de prueba. Los filtros de producto y categoría seleccionan pedidos que contienen líneas coincidentes. Los importes corresponden a los pedidos completos y el ranking se limita a las líneas filtradas. Las nuevas líneas conservan identificadores y etiqueta de categoría del momento de la compra. Para líneas anteriores se toman los datos del catálogo que existían al aplicar la migración.

### Seguridad y rendimiento

- Los listados de clientes, el detalle, los reportes, las descargas y la configuración requieren un Administrador verificado. Los clientes pueden consultar y modificar sus propias direcciones. La dirección guardada en el pedido conserva los datos históricos. Las pruebas confirmaron la protección de las rutas y de las direcciones ajenas.
- Los logotipos se validan por formato, peso y dimensiones. Se almacenan en **storage\app\private\business** y se sirven con `nosniff`. Los textos de políticas se presentan como texto y los enlaces de redes sociales requieren HTTPS.
- El CSV se genera por lotes desde PostgreSQL y aplica los mismos filtros que la pantalla. Se omiten datos personales y se neutralizan los prefijos de fórmula en celdas de texto. [OWASP · CSV Injection](https://wstg.owasp.org/latest/11-Injection/20-CSV_Injection/).
- Se agregaron índices para las fechas de pedidos, pagos aplicados y movimientos, y para las relaciones y filtros de las líneas de pedido. Los listados cargan solo una página de resultados y los gráficos se calculan mediante agregaciones SQL. Se verificó con EXPLAIN que PostgreSQL puede resolver el filtro de acreditaciones por entorno y fecha desde su índice. La revisión fue local con un conjunto pequeño de datos. [EXPLAIN en PostgreSQL](https://www.postgresql.org/docs/17/using-explain.html).
- **Composer Audit** y **npm audit** consultaron sus registros con las dependencias bloqueadas y devolvieron cero avisos publicados al momento de la verificación.

### Verificación y respaldo

- Se aplicaron las migraciones **2026_12_11_000003_create_business_and_reporting** y **2026_12_11_000004_index_operational_queries** en **artesania** y **artesania_test** por el puerto **5433**.
- Pasaron **87 pruebas con 1023 aserciones** en PostgreSQL y **cinco pruebas con 183 aserciones** de esta etapa en SQLite en memoria. El recorrido integral cubre carrito, dirección, checkout, acreditación simulada, salida de inventario, despacho, entrega, historial, dashboard y CSV. También pasaron Pint, PHPStan, TypeScript y la compilación de Vite.
- Se revisaron **36 vistas en 390, 768 y 1440 px**, con 108 comprobaciones de carga, desbordamiento horizontal y errores de JavaScript en Chromium. Se inspeccionaron las capturas de la tienda móvil y los reportes en escritorio. Las pruebas usaron una base auxiliar de PostgreSQL y cuentas temporales. [Chrome for Testing](https://googlechromelabs.github.io/chrome-for-testing/).
- Se restauró el respaldo **_local\backups\artesania-verificado-20261211-115536.dump** en una base temporal. Se compararon los conteos de migraciones, usuarios, productos, pedidos, pagos y configuración. Se eliminó la base temporal y el respaldo quedó en la carpeta privada de D:.
- Se verificaron las rutas del clúster, dependencias, registros, archivos, cachés y temporales dentro de D:. El entorno de desarrollo mantiene Mercado Pago desactivado mientras no se configuren las credenciales de prueba. Las pruebas de pago usaron respuestas simuladas y no realizaron cobros externos.

### Contraste con el planteamiento original

| Área | Estado comprobado y decisiones |
| --- | --- |
| Tienda, catálogo y publicaciones | Navegación pública, búsqueda, filtros, fotos, promociones, destacados, piezas relacionadas y favoritos operativos. El agotamiento se deriva de las existencias. El retiro se realiza desactivando la ficha y conservando la información histórica. Las variantes parametrizadas son tamaño, color y material. El acabado puede describirse en la ficha. Si el negocio necesita venderlo como opción seleccionable, queda por definir qué acabados u otras dimensiones requiere. |
| Acceso, clientes y direcciones | Autenticación, roles, perfiles, libreta de direcciones, historial y permisos comprobados. La recuperación de contraseña local conserva el transporte de correo de registro. El envío real requiere configurar y verificar un servicio de correo. |
| Inventario, checkout y entrega | Movimientos auditados, reserva de 30 minutos, cancelación, vencimiento, envío o recojo y seguimiento. El visitante puede conservar su carrito y necesita una cuenta Cliente para confirmar el pedido. El Administrador puede gestionar reembolsos y registrar existencias devueltas cuando las recibe físicamente. |
| Pagos | Integración local verificada con datos simulados. La prueba contra el sandbox de Mercado Pago requiere sus credenciales de Prueba y un webhook HTTPS accesible. Quedan pendientes la afiliación, las comisiones comerciales y la habilitación de cobros reales para una etapa posterior. |
| Negocio, reportes y operación | Configuración, permisos, CSV y restauración local comprobados. Falta que el negocio cargue su identidad, catálogo, modalidades, tarifas y políticas definitivas. Quedan por verificar el despliegue con HTTPS y el rendimiento con el volumen esperado de producción. |


## Demostración funcional local

La demostración se abre en **http://127.0.0.1:8001**. La aplicación habitual conserva su base **artesania**. El entorno de demostración usa únicamente **artesania_demo** en PostgreSQL por el puerto **5433**, el proceso HTTP de bucle local y los procesos, credenciales, imágenes, vistas compiladas y registros de **_local\demostracion**. La franja superior identifica todas sus páginas.

El catálogo contiene **15 piezas**, **4 categorías**, **30 variantes** con acabados y **15 fotografías**. Incluye precios promocionales, destacados, tres publicaciones visibles, ejemplos de stock bajo y agotado, envío de S/ 12.50 y recojo gratuito. Las fotos son referencias culturales y las fichas, precios y variantes son muestras comerciales. La página **/demostracion/creditos** y **scripts\demostracion\fotografias.json** identifican autores, licencias y fuentes. [Wikimedia Commons · Artesanía del Perú](https://commons.wikimedia.org/wiki/Category:Arts_and_crafts_in_Peru) · [The Met · Open Access](https://www.metmuseum.org/hubs/open-access).

### Recorrido de la demostración

Consulta las contraseñas en **_local\demostracion\accesos.json**. Los accesos se generan al crear el entorno y se regeneran al eliminarlo y volver a iniciarlo.

1. Abre la tienda y el catálogo. En un producto selecciona un acabado y agrega una unidad al carrito. La ficha de **Torito de Pucará multicolor** separa dos existencias por acabado y el **Retablo miniatura de nacimiento** muestra el caso agotado.
2. Inicia sesión con **cliente-demo@example.test**. Abre un pedido pendiente o crea uno con una dirección ficticia. En el detalle, **Realizar pago de prueba** abre el simulador. Puedes aprobar, rechazar o cancelar. El rechazo conserva la reserva para reintentar. La cancelación libera la reserva. La aprobación confirma el pedido y transforma la reserva en una salida de inventario.
3. Inicia sesión con **admin-demo@example.test**. Revisa pedidos, existencias por acabado, dashboard, reportes y CSV. El entorno de demostración abre el reporte en Sandbox. La vista Reales registra S/ 0.00.

La simulación usa el mismo flujo de verificación de pagos, pedidos e inventario con respuestas interceptadas dentro de Laravel. Mercado Pago permanece desactivado durante la demostración y los pagos se registran como sandbox. El acabado se conserva en la ficha, el carrito, inventario y la etiqueta histórica de la línea de pedido.

### Iniciar, detener o retirar

Desde la raíz del proyecto en D:

~~~powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Demostracion.ps1 -Accion Iniciar
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Demostracion.ps1 -Accion Detener
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Demostracion.ps1 -Accion Eliminar
~~~

**Detener** conserva el conjunto. **Eliminar** comprueba la marca de la base, detiene los dos procesos del entorno y retira la base y la carpeta privadas de demostración. Los datos de **artesania** y sus archivos permanecen separados. Al volver a iniciar, el script verifica las 15 imágenes por SHA-256 y las vuelve a descargar si ya se retiraron. El archivo de fuentes y la receta de carga quedan en el proyecto para poder recrearla.

### Resultado de verificación

- En las bases local, de pruebas y de demostración se aplicó **2026_12_11_000005_add_finish_to_product_variants**. Pasaron **87 pruebas con 1032 aserciones** en PostgreSQL, **20 pruebas con 369 aserciones** en SQLite en memoria, Pint, PHPStan, TypeScript y Vite.
- El conjunto inicial deja **4 clientes y 11 pedidos**, **6 pagos aprobados por S/ 749.50**, **2 rechazados** y **2 cancelados**. El informe excluye los pagos no acreditados del ingreso neto.
- En Chromium se realizaron **51 comprobaciones** de la tienda, el cliente y la administración a 390, 768 y 1440 píxeles. Se verificaron las 15 fotos mediante sus rutas locales. Desde la pantalla de pago se rechazó una compra, se canceló y se comprobó la liberación del stock. Otra compra se aprobó, descontó una única unidad y elevó el reporte Sandbox a **S/ 828.50**. El reporte Reales permaneció en S/ 0.00. Se verificó el CSV y se regeneró el conjunto inicial.
- Se ejecutó la retirada y recreación de la demostración. Los conteos de usuarios, productos, pedidos y pagos y el nombre comercial de **artesania** coincidieron antes y después. Los inicios repetidos mantuvieron una sola carga. El servidor final escucha en **127.0.0.1:8001**.

Las seis capturas verificadas quedaron en **_local\demostracion\capturas**. Incluyen tienda móvil, tienda de escritorio, catálogo, acabado, reportes y simulador.

## Análisis predictivo

El Administrador accede a **/admin/analitica** desde el menú lateral. Puede consultar demanda en unidades por producto activo o categoría, ventas en pedidos acreditados e ingresos brutos en soles. El panel presenta acumulados a 7, 15 y 30 días desde el cierre del historial, compara valores diarios históricos y estimados y permite consultar la tabla de valores y las métricas de cada serie. Muestra el corte en hora de Lima, el estado del entrenamiento y el aviso de historial insuficiente.

### Datos y evaluación

- Laravel agrupa hasta 365 días completos en **America/Lima**. En el entorno habitual utiliza acreditaciones reales aplicadas y las cantidades y categorías guardadas en las líneas del pedido. Los ingresos brutos incluyen el total acreditado antes de reembolsos y comisiones. La demanda se estima con unidades vendidas y puede subestimar la demanda durante periodos sin disponibilidad.
- El entrenamiento requiere al menos 150 días desde el primer registro y 20 días con actividad. Pandas completa con cero los días sin actividad después del primer registro. El día en curso se excluye del historial.
- Python compara repetición semanal, regresión Ridge y Random Forest en dos bloques cronológicos de 30 días. Entrena con días anteriores al bloque y usa valores conocidos o pronósticos anteriores para generar cada paso. Selecciona el menor MAE diario y usa RMSE para desempatar. El tercer bloque de 30 días queda reservado para medir el error del ganador y de la repetición semanal. Después reentrena el ganador con todo el historial y publica los resultados en PostgreSQL. [Validación temporal en Scikit-learn](https://scikit-learn.org/stable/modules/generated/sklearn.model_selection.TimeSeriesSplit.html).
- La tendencia compara los últimos 28 días con los 28 anteriores y marca subida o bajada a partir del 10 %. El agotamiento se estima acumulando la demanda pronosticada desde la fecha de consulta sobre el stock disponible actual, descontadas las reservas. La reposición sugerida es la diferencia positiva entre la demanda a 15 días redondeada hacia arriba más el mínimo del producto y las unidades disponibles. El panel consulta estos datos sin generar movimientos.
- El historial sintético se guarda exclusivamente en **artesania_demo**, en **predictive_demo_days**. Usa 210 días para 14 productos y 40 días para el último. Las series de demostración se calculan desde ese historial y sus resultados quedan en esa misma base. La acción **Eliminar** de la demostración también retira su historial y sus modelos. La carga repetida conserva los registros de esa demostración.

### Operación local

Desde la raíz de D: en PowerShell, con PostgreSQL local iniciado:

~~~powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Preparar-Analitica.ps1
. .\scripts\Entorno-Local.ps1
Set-LocalEnvironment
Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'predictive:train')
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Demostracion.ps1 -Accion Analitica
~~~

El último comando requiere una demostración inicializada. Aplica migraciones, genera su historial si está vacío y entrena de inmediato. Ambos programadores ejecutan **predictive:train** a las **04:15 de Lima** mientras sus procesos locales estén activos. El resultado se publica en una transacción y se conserva la evaluación previa si un entrenamiento falla. El registro de la ejecución programada queda en **storage\logs\predictive.log** del entorno correspondiente.

Python **3.13.17 x64** se extrajo del paquete oficial de NuGet verificado por SHA-256 a **_local\tools\python-3.13.17\tools**. El entorno virtual, la caché de pip, su configuración y los temporales de instalación quedan en **_local\analitica**. **analytics\requirements.lock** fija las versiones de Pandas **3.1.2**, Scikit-learn **1.10.0** y sus dependencias. Los modelos privados y el espacio temporal de entrenamiento usan **_local\analitica\real** y **_local\demostracion\analitica**, respectivamente. [Python para Windows en NuGet](https://docs.python.org/3/using/windows.html#the-nuget-org-packages).

### Verificación del 11 de diciembre de 2026

- Se aplicó la migración **2026_12_11_000006_create_predictive_analysis_tables** en **artesania**, **artesania_test** y **artesania_demo** de PostgreSQL **17.12**, puerto **5433**. La base principal contiene cero registros sintéticos y muestra historial insuficiente en ventas e ingresos.
- La demostración conserva **2980 registros diarios** de 15 productos. Produjo **20 series entrenadas** con corte al **10/12/2026**. Random Forest se seleccionó en 11 series y Ridge en 9. **Retablo miniatura de nacimiento** muestra historial insuficiente con 40 días. El reentrenamiento reemplazó el artefacto anterior y conservó los 11 pedidos, los 10 intentos de pago y los 48 movimientos de inventario existentes. Se comprobaron el directorio del clúster, los ejecutables, la caché, los temporales y el modelo dentro de D:.
- Pasaron **90 pruebas con 1092 aserciones** en PostgreSQL, **3 pruebas con 60 aserciones** en SQLite en memoria y **4 pruebas** del pronóstico en Python. Pasaron PHPStan, TypeScript y la compilación de Vite. Se verificó por HTTP la ruta compilada para administradores de ambos entornos y la proyección por categoría en la demostración.

## Etapa 11 · Revisión de diseño y experiencia de usuario

- La tienda comparte una identidad en crema, terracota y marrón con el panel. La portada, las categorías y las fichas aprovechan las fotografías publicadas. El catálogo concentra la búsqueda y permite abrir los filtros en pantallas estrechas. Los mensajes de precios y disponibilidad acompañan a cada pieza.
- El carrito incorpora miniaturas, precios unitarios y un resumen de compra. El checkout distingue envío y recojo, recalcula el total con la cotización existente y permite consultar o registrar la dirección. Los formularios muestran el estado de las operaciones y anuncian errores y confirmaciones. Las cantidades, promociones, tarifas, reservas y permisos siguen sujetos a las validaciones del servidor.
- El menú del panel agrupa las secciones y se cierra al navegar en un celular. Las tablas de reportes permiten desplazamiento con teclado. Los gráficos ofrecen tablas de valores, distinguen el historial del pronóstico con color y trama e identifican el modelo elegido. Los reportes conservan la escala alrededor de cero cuando los ingresos netos son negativos.
- El sitio declara español de Perú, dispone de un enlace para saltar al contenido y ofrece foco visible. Se revisaron los pares de color principales. Los contrastes calculados para texto y botones estuvieron entre **5.77:1 y 14.68:1**. El borde del campo de la tienda obtuvo **3.40:1** respecto de su fondo. [Referencia WCAG 2.2](https://www.w3.org/WAI/WCAG22/quickref/).

### Criterios de cierre y resultados del 11 de diciembre de 2026

- La revisión de la demostración abarcó la portada, el catálogo y sus filtros, fichas, carrito, envío y recojo, acceso y perfil, panel, inventario, reportes y análisis predictivo. Se corrigieron los nombres truncados en listados, los estados de foco y el cierre del menú móvil. En la portada, cada categoría toma su foto de un producto activo con imagen principal. Se comprobó que al desactivar el producto se retire su foto de esa categoría.
- La compilación de Vite, TypeScript, Pint y PHPStan pasaron. La regresión en PostgreSQL completó **90 pruebas y 1108 aserciones**. La suite de tienda completó **7 pruebas y 180 aserciones** en SQLite en memoria. Las **4 pruebas** del pronóstico pasaron con Python 3.13.17.
- La revisión en Chromium portátil **159.0.8154.59** completó **106 comprobaciones** a 390, 768 y 1440 px. Las **6 revisiones adicionales** de cierre comprobaron las cuatro fotos de categorías, el foco visible del anuncio, el acceso por teclado a los filtros predictivos y el perfil a 390 y 1440 px. Los archivos de evidencia están en **_local\ux\capturas**, junto con las capturas de tienda, carrito, compra, panel y analítica.
- La instancia revisada fue **artesania_demo**, servida en **127.0.0.1:8001**. Al finalizar conservaba **11 pedidos, 10 intentos de pago y 21 series predictivas**, con **0 líneas de carrito**. Se comprobó que el clúster de PostgreSQL 17.12, los recursos compilados, la caché y el perfil de Chrome portátil y las capturas permanecen dentro de **D:\VACACIONES2027\ARTESANIA_ECOMMERCE**. Se utilizaron las dependencias existentes.
- Git conserva el repositorio en **main** sin un primer commit. `git status` lista el contenido del proyecto como archivos sin seguimiento y `git diff` carece de una versión registrada para la comparación.

## Etapa 12 · Auditoría técnica previa al lanzamiento

Auditoría local del 11 de diciembre de 2026. Los criterios fueron comprobar controles de acceso y datos, conservar las reglas comerciales bajo concurrencia, medir consultas y carga, restaurar un respaldo y revisar el contenido del primer commit. El entorno utilizó PHP 8.4.28, PostgreSQL 17.12, Node 24.24.0 y Python 3.13.17 dentro de D:.

### Arquitectura y seguridad

- Las rutas controlan la autenticación y los permisos. Los casos de uso aplican precios, cambios de estado y reservas en el servidor. La revisión redujo el trabajo repetido al limitar el vencimiento de pedidos a la cuenta, al pedido o a los artículos del carrito consultado. El programador conserva el barrido general. La consulta de configuración pública de la tienda pasó a ejecutarse solo cuando se usan esas propiedades de Inertia.
- Se revisaron los usos de SQL crudo, los filtros y la búsqueda. Los valores procedentes de solicitudes se pasan como parámetros y los fragmentos SQL se construyen con expresiones del código. Se revisó el renderizado de datos editables en React, la validación de enlaces y la propiedad de pedidos, carritos, direcciones y fotografías. En la copia local, una cuenta Cliente recibió HTTP 403 en una ruta administrativa y una solicitud de carrito sin token CSRF recibió HTTP 419. [OWASP ASVS](https://owasp.org/www-project-application-security-verification-standard/).
- Se ocultaron datos personales innecesarios en los listados de pedidos, se limitó por IP la autenticación junto con el límite por cuenta o sesión, y se fortalecieron los valores predeterminados de cookies y sesiones. Las rutas web aplican controles contra enmarcado y detección de tipos, una política de referente y caché privada sin almacenamiento en las respuestas autenticadas y del carrito. Los registros de sesión respetan la configuración explícita del entorno existente.
- Las imágenes se entregan desde discos privados mediante rutas que verifican el recurso. Se retiró el acceso genérico servido por el disco local y se agregaron límites de dimensiones para nuevas fotos de productos y publicaciones. Se verificaron la lectura de una imagen publicada, la protección de imágenes ajenas y la retirada de imágenes al desactivar un producto.
- La conciliación, verificación y devolución del flujo de prueba quedaron limitadas a intentos de sandbox. Se revisaron la configuración de credenciales, la firma y vigencia de webhooks, la consulta al proveedor, la idempotencia y la liquidación de reservas. Las pruebas de cobro usaron respuestas simuladas. Antes de conectar el servicio, se debe verificar el entorno de las credenciales desde el panel del proveedor, pues el prefijo del token no lo distingue. [Mercado Pago · Credenciales de prueba](https://www.mercadopago.com.pe/developers/en/docs/checkout-api-orders/resources/test-accounts).
- Composer y npm informaron cero avisos de vulnerabilidad en los archivos de bloqueo, y OSV informó cero avisos para los diez paquetes de Python fijados. Se compararon los candidatos al commit con patrones de secretos y con los valores privados locales, sin registrar dichos valores. Se excluyeron las copias, los archivos SQLite, el bytecode, los registros, los datos locales y las dependencias regenerables.

### Consultas, carga y concurrencia

- En una copia recién restaurada de la demostración se añadieron 25 000 pedidos y 75 000 eventos sintéticos. Con siete ejecuciones por consulta, el índice de estado e identificador redujo la mediana del listado filtrado de **0.237 a 0.121 ms**. El índice de pedido e identificador de evento redujo la del historial de **5.842 a 0.211 ms**. Se comprobó el uso de los índices con `EXPLAIN ANALYZE`. [PostgreSQL 17 · EXPLAIN](https://www.postgresql.org/docs/17/using-explain.html).
- El servidor HTTP local de PHP atendió **168 solicitudes con ocho clientes** a siete rutas de lectura, con HTTP 200 en todas y un p95 por ruta de **3.44 a 3.59 s**. En la comprobación posterior, tras aplazar la consulta de configuración para las respuestas de medios, las **56 solicitudes con ocho clientes** tuvieron p95 de **3.08 a 3.23 s**. Las siete solicitudes en serie tardaron **0.32 a 0.48 s** cada una. Los lotes tienen tamaños distintos. El rendimiento y la latencia del despliegue deberán medirse en el servidor y con el volumen de lanzamiento.
- En PostgreSQL, ocho procesos compitieron por tres unidades pidiendo dos cada uno. Se aceptó un pedido y los otros siete fueron rechazados por existencias. Ocho reintentos simultáneos de un mismo carrito devolvieron el mismo identificador. En ambos casos se registró una sola reserva, quedaron dos unidades reservadas de tres y el vencimiento restauró la disponibilidad inicial. [PostgreSQL 17 · Bloqueos de filas](https://www.postgresql.org/docs/17/explicit-locking.html).

### Fiabilidad predictiva, respaldo y cierre

- Se verificó que cambiar los datos del bloque final altera su error y conserva la selección del modelo. Se regeneraron veinte series aptas de demostración con una evaluación independiente. En 18 series el modelo elegido obtuvo menor MAE que la repetición semanal y en 2 obtuvo mayor MAE. Una serie de demostración y las dos de la tienda habitual continúan con historial insuficiente. Las series sintéticas demuestran el proceso. Para estimar la fiabilidad comercial se requieren acreditaciones reales representativas y una revisión periódica de errores. [Scikit-learn · Validación temporal](https://scikit-learn.org/stable/modules/generated/sklearn.model_selection.TimeSeriesSplit.html).
- Se verificó el catálogo del respaldo anterior y se crearon respaldos antes de aplicar la migración. Las dos restauraciones completaron el esquema y coincidieron con sus fuentes en conteos de usuarios, pedidos, líneas, pagos, productos, inventario y series. Los archivos privados se extrajeron y se cotejaron por SHA-256, con 17 archivos en la demostración. Se conservaron el respaldo de la tienda y su archivo de medios en **_local\backups**. [PostgreSQL 17 · pg_dump](https://www.postgresql.org/docs/17/app-pgdump.html).
- Pasaron **92 pruebas y 1132 aserciones** en PostgreSQL, **4 pruebas** en Python, Pint, PHPStan, la compilación de Vite y TypeScript. Se comprobó la evaluación independiente en el panel a 390 y 1440 px. La migración de índices quedó aplicada en las bases de la tienda y la demostración. Se retiraron las dos bases temporales marcadas y se conservaron sus evidencias en D:.
- El primer commit usa una identidad local del proyecto porque Git carecía de un nombre y correo configurados. El índice se revisa nuevamente antes de confirmarlo. El repositorio se mantiene local.
- Antes de un lanzamiento público quedan pendientes un entorno HTTPS con configuración de producción, la prueba de carga del despliegue y una restauración desde un respaldo fuera del equipo. La integración externa de Mercado Pago requiere su propia validación en sandbox con credenciales aprobadas y un webhook HTTPS. Esta auditoría se ejecutó con pagos externos deshabilitados.

## Etapa 13 · Validación externa de Mercado Pago y SMTP

Preparación y verificación local del 11 de diciembre de 2026. El entorno habitual conserva Mercado Pago desactivado y `MAIL_MAILER=log`. La demostración conserva su simulador y su transporte de registro. La verificación usó PHP y Node portátiles y una base PostgreSQL temporal en el clúster de D: por el puerto 5433.

### Mercado Pago Checkout API con Orders

1. Desde una cuenta de Mercado Pago Perú, abre **Mis integraciones** y selecciona o crea una aplicación de **Checkout API con Orders**. En **Prueba → Credenciales de prueba**, toma la clave pública y el Access Token. Usa el identificador numérico de la cuenta vendedora a la que pertenecen las credenciales de prueba. Si el portal solicita cuentas de prueba, usa comprador y vendedor distintos. Verifica el entorno en el panel. El prefijo del token por sí solo no identifica el entorno. [Aplicación y credenciales de prueba](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/create-application).
2. Cuando se autorice una URL HTTPS de pruebas, registra `https://<host-de-pruebas>/webhooks/mercadopago` en **Webhooks**, modalidad de prueba y tópico **Order**. Copia el secreto de firma de ese registro. Usa una instancia de pruebas con base y cuentas aisladas, `APP_ENV=local`, `APP_DEBUG=false` y `APP_URL` con el origen HTTPS autorizado. Conserva el reloj sincronizado y asegúrate de que el proxy entregue `x-signature`, `x-request-id` y la query original al receptor. [Notificaciones de Orders](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/notifications).
3. Rellena `MP_SANDBOX_PUBLIC_KEY`, `MP_SANDBOX_ACCESS_TOKEN`, `MP_SANDBOX_SELLER_ID` y `MP_SANDBOX_WEBHOOK_SECRET` en el `.env` privado de esa instancia en D:. Mantén `MP_SANDBOX_ENABLED=false` durante la preparación y `MP_SANDBOX_YAPE_ENABLED=false` hasta confirmar disponibilidad. Activa `MP_SANDBOX_ENABLED=true` cuando estén listas las credenciales de prueba y el receptor HTTPS autorizado. Reinicia el servidor y el programador para cargar la configuración. Si se usa caché de configuración, límpiala con el PHP portátil antes de reiniciar.
4. Ejecuta la consulta de medios indicada abajo. Consulta la API de Mercado Pago mediante GET y muestra la presencia de tarjetas y Yape activos sin crear órdenes ni mostrar secretos. Si Yape aparece activo y está disponible para la aplicación de pruebas, cambia `MP_SANDBOX_YAPE_ENABLED=true` y vuelve a cargar la configuración. Confirma la disponibilidad efectiva mediante una compra de prueba. [Consulta de medios de pago](https://www.mercadopago.com.pe/developers/es/reference/online-payments/checkout-api/payment-methods/get).
5. Usa únicamente los datos ficticios de las guías oficiales. En tarjetas, verifica un caso aprobado y un rechazo, y comprueba que puedes reintentar un pedido rechazado. Si Yape está habilitado, usa los teléfonos y códigos de la tabla de sandbox para repetir los casos disponibles. Comprueba que un pago aprobado en soles confirma el pedido y descuenta la reserva una sola vez, que un rechazo permite reintentar y que la cancelación o el vencimiento libera la reserva según el estado del pedido. [Pruebas con tarjetas](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/integration-test/cards) · [Pruebas con Yape](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/integration-test/yape).
6. Comprueba en el panel la entrega de un evento de una orden creada con credenciales de prueba y contrasta su estado con el pedido de Laravel. El receptor verifica la firma y vigencia del evento de prueba y consulta la orden remota para decidir si aplica el cambio. Un HTTP 200 en el simulador de entregas verifica la recepción. La confirmación del pedido y la salida de inventario se comprueban con una orden de prueba y su entrega real desde el sandbox. Revisa también que la entrega repetida no cambie el inventario. [Notificaciones de Orders](https://www.mercadopago.com.pe/developers/es/docs/checkout-api-orders/notifications).

### Correo transaccional y SMTP

Las plantillas en español incluyen verificación de cuenta al registrarse, recuperación de contraseña, confirmación tras acreditación y seguimiento de pedidos. Las dos primeras usan los enlaces firmados o tokens de Laravel. Los avisos del pedido se encolan al confirmar la transacción de PostgreSQL, se envían a la dirección verificada de la cuenta y enlazan al detalle autenticado del pedido. El programador local revisa cada minuto la cola `mail` cuando la conexión es `database`. Los trabajos agotados se pueden revisar con `artisan queue:failed`. [Laravel · Correo](https://laravel.com/docs/13.x/mail) · [Laravel · Notificaciones](https://laravel.com/docs/13.x/notifications).

1. En un servicio de correo SMTP que ya utilices, solicita o genera credenciales de aplicación para pruebas según su documentación. Obtén el host, puerto, modalidad TLS y remitente verificado. Elige un buzón de prueba bajo tu control. En caso de usar un dominio propio, verifica con ese proveedor los registros de autenticación de remitente que requiera.
2. En el `.env` privado de la instancia de prueba, configura `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` y `MAIL_FROM_NAME`. Usa `MAIL_SCHEME=smtp` con STARTTLS, habitualmente en el puerto 587, o `MAIL_SCHEME=smtps` para TLS implícito, habitualmente en el puerto 465. Conserva `MAIL_REQUIRE_TLS=true` y deja `MAIL_URL` sin definir cuando uses campos individuales. `MAIL_TIMEOUT` vale 10 segundos por defecto. Define `MAIL_EHLO_DOMAIN` si el proveedor lo solicita y comprueba `APP_URL` para que los enlaces apunten al origen correcto. [Laravel · Configuración de transporte](https://laravel.com/docs/13.x/mail).
3. Reinicia los procesos tras actualizar la configuración y ejecuta el envío al destinatario de prueba. La aceptación por el servidor SMTP se contrasta con la recepción en el buzón. Repite el flujo de registro, recuperación, acreditación y un cambio de estado. Abre los enlaces y comprueba sus destinos. Si el programador está detenido, procesa la cola de correo con el último comando del bloque siguiente.

Ejecuta desde la raíz del proyecto en D:. Elige únicamente el comando de la verificación autorizada y sustituye el destinatario por el buzón de prueba acordado.

```powershell
. .\scripts\Entorno-Local.ps1
Set-LocalEnvironment
Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'integraciones:comprobar-mercadopago')
Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'integraciones:probar-smtp', 'buzon@example.test')
Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'queue:work', 'database', '--queue=mail', '--stop-when-empty')
```

Guarda los secretos exclusivamente en el `.env` privado ignorado por Git. La plantilla `.env.example` solo contiene valores de referencia. Conserva también privados los registros de `MAIL_MAILER=log` porque pueden incluir enlaces de acceso de un solo uso. Usa identidades de prueba en los flujos con SMTP y en el entorno al que se enruten los webhooks.

### Resultados y validaciones externas pendientes

- Un receptor HTTP en bucle local devolvió **401** a un webhook sin firma y **200** al evento firmado y a su repetición. La consulta simulada de Orders acreditó una vez, convirtió la reserva en una única salida y encoló los avisos de confirmación y seguimiento. Las pruebas de regresión cubren asimismo el control de Yape, el rechazo de pagos y la reconciliación.
- Un receptor SMTP de bucle local autenticó **cuatro conexiones** y recibió **seis correos**, cuatro con HTML y texto y dos de diagnóstico. Se comprobó la entrega por STARTTLS con un certificado temporal de confianza para la prueba y el rechazo de una conexión cuando el servidor no ofrecía STARTTLS y la aplicación exigía TLS. El programador enumera el trabajo periódico de la cola de correo. Se retiró la base temporal tras las comprobaciones y la evidencia quedó en `_local\integraciones` en D:.
- Pasaron **97 pruebas y 1169 aserciones** en PostgreSQL, Pint, PHPStan, TypeScript y la compilación de Vite. Se utilizaron las dependencias existentes.
- Para continuar se requiere que el titular configure las credenciales de prueba de Mercado Pago y su secreto de webhook, autorice una URL HTTPS para la instancia aislada y configure las credenciales SMTP con un remitente y un buzón de prueba autorizados. Quedan por verificar con los servicios externos la disponibilidad efectiva de tarjetas y Yape, la entrega firmada de Mercado Pago y su conciliación, la negociación TLS con el SMTP del proveedor y la recepción de los correos en el buzón. Las verificaciones de esta etapa se ejecutaron en el equipo y con respuestas de pago simuladas.

## Etapa 14 · Preparación para producción

El [README](README.md) reúne instrucciones para instalar, ejecutar y mantener la tienda. El [manual de producción](deploy/PRODUCCION.md) compara VPS y PostgreSQL administrado, registra los costos de referencia y detalla el despliegue autorizado, los permisos y la recuperación. Los archivos de referencia para Caddy, PHP-FPM, systemd y las variables de entorno carecen de credenciales. La indexación, la demostración y Mercado Pago quedan desactivados en la plantilla de producción.

- Se preparó un origen HTTPS canónico, cookies seguras y validación del hostname. Caddy 2.11.9 validó la plantilla con dominios reservados. PHP-FPM dispone de límites de procesos y OPcache. Vite precarga únicamente la variante inicial de Instrument Sans. Caddy habilita compresión y caché inmutable para archivos compilados con huella. El checkout y el inventario siguen consultando PostgreSQL.
- Laravel entrega título, descripción, URL canónica y datos sociales en el HTML inicial. Las fichas públicas añaden datos estructurados de producto en soles y disponibilidad. `robots.txt` y el sitemap se activan explícitamente con un origen HTTPS. El sitemap excluye fichas inactivas y borradores. Las páginas de error y mantenimiento en español se pueden presentar sin depender de los recursos de Vite.
- Se prepararon el programador y la cola supervisada para Linux. Se eliminó la dependencia de una única ruta Windows para invocar Python y se conservaron sus restricciones locales en D:. Un temporizador diario de systemd ejecuta el respaldo lógico de PostgreSQL y los medios privados. Cada paquete verifica sus sumas y la restauración exige una base vacía y un directorio de medios nuevo. El destino externo cifrado y la retención se configuran cuando se autorice el alojamiento.

### Verificación local del 11 de diciembre de 2026

- Se creó una instantánea de Git exclusivamente bajo `_local\produccion`, con los cambios de las etapas 13 y 14. Desde otro clon de esa instantánea se instalaron **102 paquetes PHP de producción, 198 paquetes npm y 10 distribuciones Python**, usando los archivos de bloqueo y archivos de caché en D:. La instalación limpia detectó que faltaban los directorios de ejecución de Laravel. Se incluyeron sus archivos `.gitignore` para recrear la estructura al clonar y se mantuvieron ignorados los registros y archivos generados.
- Con PHP 8.4.28, Node 24.24.0, PostgreSQL 17.12 y Python 3.13.17 se aplicaron las **16 migraciones** a una base temporal. Vite, TypeScript, el control de requisitos de Composer, `artisan optimize`, la cola de PostgreSQL y el entrenamiento sin historial suficiente completaron. Pasaron **100 pruebas y 1207 aserciones** en PostgreSQL, Pint, PHPStan y las **cuatro pruebas** predictivas en Python.
- El servidor local de la copia respondió **200** en portada, salud y un recurso compilado. Devolvió **400** para un host distinto y **404** para una ruta ausente. Se comprobó la cookie segura y el mantenimiento **503** con `Retry-After: 120`. El sitemap respondió **404** con indexación desactivada y **200** tras activarla temporalmente con el dominio reservado. El ensayo devolvió la configuración a indexación desactivada.
- Se restauró el paquete en una segunda base aislada. Coincidieron el nombre comercial de prueba, el número de migraciones, el registro predictivo y el SHA-256 del medio de prueba. Un manifiesto con una suma alterada se rechazó antes de escribir archivos o acceder a la base. Se retiraron las dos bases temporales marcadas. El respaldo y la evidencia quedaron bajo `_local\produccion` en D:.
- El despliegue real requiere elegir proveedor y dominio, autorizar un entorno externo, comprobar DNS, emisión y renovación de TLS, ejecutar PHP-FPM y systemd en el VPS y ensayar una copia externa. El repositorio principal sigue local. El ensayo no contrató alojamiento, publicó el sistema ni habilitó pagos.

## Cierre técnico de v1.0.0

El alcance de la versión se contrastó con el [planteamiento original](Planteamiento_Tienda_Artesanias.md). La moneda operativa es el sol peruano. El [README](README.md) reúne los comandos de inicio y parada para ambos entornos y el [manual de producción](deploy/PRODUCCION.md) recoge el procedimiento para un eventual despliegue autorizado.

### Funcionalidades implementadas

| Área | Alcance de v1.0.0 |
| --- | --- |
| Tienda pública | Portada, categorías, búsqueda y filtros, fichas con galería y variantes, disponibilidad, destacados, ofertas, relacionados, favoritos, información y políticas del negocio. |
| Identidad y clientes | Navegación de invitado, registro con rol Cliente, verificación de cuenta, recuperación de contraseña, perfil, direcciones, paneles separados, permisos de backend y seeder de administrador. La administración puede gestionar clientes y consultar su historial de compras. |
| Catálogo y publicaciones | Gestión de categorías, productos y SKU, fotografías con imagen principal, variantes de tamaño, color, material y acabado, borrador, activo e inactivo, precios promocionales, banners y anuncios con fechas y orden. El estado agotado se calcula a partir de existencias. La desactivación conserva el historial de ventas. |
| Inventario | Stock por producto o variante, mínimos, alertas, entradas, salidas, ajustes, historial y responsables. PostgreSQL protege las reservas, el descuento y la liberación frente a operaciones concurrentes. |
| Compra y entrega | Carrito persistente para visitante y cliente, cotización validada en el servidor, checkout con cuenta, envío o recojo, pedidos con código único, vencimiento, cancelación, historial, seguimiento, gestión administrativa y devolución de existencias según recepción. |
| Pagos | La demostración simula aprobación, rechazo y cancelación. La integración de prueba con Mercado Pago Orders contempla tokenización en el navegador, verificación backend, webhooks firmados, conciliación, reembolsos e idempotencia. La entrega pública con cobros reales requiere una etapa autorizada. |
| Administración y reportes | Indicadores de ventas, ingresos, pedidos e inventario, gráficos por periodo y productos, filtros y CSV, separación de operaciones reales y de prueba, configuración del nombre, logotipo, contacto, redes y políticas. |
| Correo | Plantillas en español para verificación de cuenta, recuperación, confirmación y seguimiento, cola de pedidos y verificación mediante SMTP local. |
| Análisis predictivo | Demanda por producto y categoría, ventas e ingresos a 7, 15 y 30 días, tendencias, agotamiento y sugerencias de reposición, gráficos, MAE y RMSE con evaluación cronológica, entrenamiento programado y aviso de historial insuficiente. Los datos sintéticos se limitan a la demostración. Las recomendaciones se muestran al administrador para su revisión. |
| Demostración y operación | Demostración aislada con 15 productos, fotos, variantes, existencias y pedidos. Diseño adaptable, metadatos, sitemap, mantenimiento y errores en español. Plantillas de HTTPS, PHP-FPM, tareas programadas, cola y respaldo con restauración probada localmente. |

### Validaciones externas pendientes

- **Mercado Pago.** Usar credenciales de prueba de una cuenta peruana y un webhook HTTPS autorizado. Comprobar disponibilidad y casos aprobados y rechazados con tarjetas y, si está disponible, Yape. Verificar entrega firmada, conciliación y reembolsos con órdenes del sandbox. La afiliación, las comisiones y los cobros reales requieren una decisión comercial independiente. [Procedimiento de prueba](#etapa-13--validación-externa-de-mercado-pago-y-smtp).
- **Correo.** Configurar un remitente, un proveedor SMTP y un buzón de prueba autorizados. Comprobar TLS, autenticación y recepción de los cuatro correos en destino. [Procedimiento SMTP](#correo-transaccional-y-smtp).
- **Alojamiento y dominio.** Elegir proveedor y dominio. Validar DNS, certificado y renovación TLS, PHP-FPM, systemd, envíos de correo y la restauración desde un destino externo. Medir carga y latencia desde Perú y revisar el sitemap en el dominio aprobado. [Manual de producción](deploy/PRODUCCION.md).
- **Operación comercial.** Validar las tarifas, políticas, medios de entrega y contenido definitivos con el negocio. Medir la fiabilidad del pronóstico con suficiente historial real y revisar su error por producto y categoría.

### Verificación de cierre

- La tienda principal en el puerto 8000 y la demostración en el puerto 8001 respondieron HTTP 200. Los conteos de usuarios, productos, pedidos, intentos de pago y registros de inventario coincidieron antes y después del ensayo en ambas bases.
- La última regresión pasó con **100 pruebas y 1207 aserciones** en PostgreSQL, **4 pruebas** predictivas en Python y la comprobación de TypeScript. Se utilizaron las dependencias existentes. Los registros de verificación quedan bajo `_local\cierre-v1` en D:.
- El comando de inicio principal usa `--no-reload` para conservar `PGPASSFILE` y la configuración del entorno portátil. El README indica cómo detener los servidores antes de cerrar el clúster PostgreSQL compartido.

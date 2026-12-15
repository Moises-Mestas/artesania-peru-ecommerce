# Manual de usuario · Artesanía Perú v1.0.0

La tienda permite explorar artesanías, comprar con una cuenta Cliente y administrar el negocio desde un panel protegido. Este manual describe la instalación local ya preparada y los recorridos que puedes practicar en la demostración.

- [Iniciar y detener el sistema](#iniciar-y-detener-el-sistema)
- [Visitante](#visitante)
- [Cliente](#cliente)
- [Administrador](#administrador)
- [Análisis predictivo](#análisis-predictivo)
- [Ejercicio de principio a fin](#ejercicio-de-principio-a-fin)
- [Solución de problemas frecuentes](#solución-de-problemas-frecuentes)

## Iniciar y detener el sistema

| Entorno | Dirección | Uso |
| --- | --- | --- |
| Tienda principal | http://127.0.0.1:8000 | Trabaja con los datos de la base `artesania`. |
| Demostración | http://127.0.0.1:8001 | Practica con la base separada `artesania_demo`, que contiene productos, pedidos, pagos simulados e historial predictivo de ejemplo. Su franja superior identifica el entorno. |

Los dos entornos comparten PostgreSQL en `127.0.0.1:5433`. Ejecuta los comandos con Windows PowerShell desde el proyecto en D:. La preparación inicial de herramientas y dependencias se describe en el [README](README.md).

### Iniciar la tienda principal

1. Abre PowerShell y ejecuta lo siguiente.

   ```powershell
   Set-Location -LiteralPath 'D:\VACACIONES2027\ARTESANIA_ECOMMERCE'
   powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -NoExit -File .\scripts\Iniciar-Entorno.ps1
   ```

2. En la sesión que queda abierta, inicia el servidor HTTP.

   ```powershell
   . .\scripts\Entorno-Local.ps1
   Set-LocalEnvironment
   Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'serve', '--host=127.0.0.1', '--port=8000', '--tries=1', '--no-reload')
   ```

3. Abre [la tienda principal](http://127.0.0.1:8000/). Mantén abierta esa consola. `--no-reload` conserva las variables del entorno portátil, incluida `PGPASSFILE`. Si cambias `.env`, reinicia el servidor HTTP.

### Iniciar o detener la demostración

Desde la raíz, ejecuta la primera orden para iniciar o la segunda para detener.

```powershell
Set-Location -LiteralPath 'D:\VACACIONES2027\ARTESANIA_ECOMMERCE'
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Demostracion.ps1 -Accion Iniciar
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Demostracion.ps1 -Accion Detener
```

Abre [la demostración](http://127.0.0.1:8001/) o su [pantalla de inicio de sesión](http://127.0.0.1:8001/login). Para administrar usa `admin-demo@example.test` y para comprar usa `cliente-demo@example.test`. Consulta las contraseñas vigentes en el archivo privado `_local\demostracion\accesos.json`. Si alternas entre cuentas, cierra la sesión de una o usa dos perfiles de navegador. El comando **Detener** conserva la base y los archivos y deja PostgreSQL disponible para la tienda principal.

### Apagar el entorno completo

1. Detén la demostración si está en ejecución.
2. Pulsa **Ctrl+C** en la consola que ejecuta la tienda principal.
3. Desde la raíz, detén el programador principal y PostgreSQL. Este paso se puede usar también después de cerrar una sesión dedicada exclusivamente a la demostración.

   ```powershell
   powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Detener-Entorno.ps1
   ```

## Visitante

Las rutas de las siguientes secciones se añaden a la dirección del entorno elegido. Cuando una ruta incluye llaves, abre el elemento correspondiente desde la interfaz. El sistema inserta su identificador o código automáticamente.

| Ruta | Pantalla |
| --- | --- |
| `/` | Portada, novedades, destacados, promociones y categorías |
| `/catalogo` | Catálogo y filtros |
| `/catalogo/{id}` | Ficha de una pieza |
| `/negocio` | Información, contacto, redes y políticas que publicó la tienda |
| `/carrito` | Carrito |
| `/register` · `/login` · `/forgot-password` | Registro, inicio de sesión y recuperación |
| `/demostracion/creditos` | Créditos de las imágenes en la demostración |

### Buscar una pieza y revisar sus opciones

1. En la portada elige una categoría, abre un banner o entra en **Catálogo**.
2. Escribe el nombre o SKU y combina la búsqueda con categoría, precio mínimo o máximo y disponibilidad. En un celular abre el panel de filtros. Usa la paginación para consultar resultados adicionales.
3. Abre una ficha para revisar la galería, la descripción y el precio en soles. Si hay una oferta, la ficha muestra el precio promocional.
4. Elige la variante disponible. Una variante puede combinar tamaño, color, material y acabado. La ficha muestra el saldo correspondiente a esa combinación.

**Ejemplo.** Busca **Torito de Pucará multicolor** en la demostración y compara la disponibilidad de sus acabados. **Retablo miniatura de nacimiento** se preparó como ejemplo de agotado. La disponibilidad que muestra cada ficha depende del stock vigente.

### Agregar al carrito

1. En la ficha, selecciona la variante cuando corresponda, indica la cantidad y pulsa **Agregar al carrito**.
2. En `/carrito`, revisa las líneas. Puedes cambiar una variante o cantidad y pulsar **Actualizar**, o quitar una pieza con su botón de retiro.
3. Revisa el resumen y pulsa **Continuar a la compra**. La confirmación del pedido requiere una cuenta Cliente. Si inicias sesión desde el mismo navegador, revisa el carrito resultante antes de confirmar. El sistema combina el carrito de visitante con el de la cuenta según la disponibilidad.

Agregar una pieza al carrito permite revisar la compra. La reserva empieza al confirmar el pedido.

## Cliente

| Ruta | Uso |
| --- | --- |
| `/cliente/dashboard` | Panel de la cuenta |
| `/cliente/direcciones` | Libreta de direcciones |
| `/favoritos` | Piezas guardadas |
| `/compra` | Datos de entrega y confirmación del pedido |
| `/cliente/pedidos` · `/cliente/pedidos/{código}` | Historial y detalle |
| `/cliente/pedidos/{código}/pago` | Pago de prueba, cuando está disponible |
| `/settings/profile` · `/settings/security` · `/settings/appearance` | Perfil, seguridad y apariencia |

### Crear y administrar la cuenta

1. Abre `/register`, completa nombre, correo y contraseña, confirma la contraseña y envía el formulario. La cuenta se crea con rol Cliente.
2. Abre el enlace de verificación recibido. Usa **Reenviar correo de verificación** si hace falta. En el entorno local con correo a registro, pide el enlace al responsable del entorno.
3. En `/login`, entra con el correo y contraseña. El menú de la cuenta permite abrir la configuración y cerrar sesión. Edita el nombre o correo en **Perfil**. Si cambias el correo, verifica la nueva dirección.
4. En **Seguridad**, puedes cambiar la contraseña. Escribe la actual, confirma la nueva y pulsa **Guardar contraseña**. Para habilitar el segundo factor, pulsa **Activar verificación**, escanea el código QR con una aplicación de autenticación, confirma el código que genera y guarda tus códigos de recuperación. Para agregar una clave de acceso, sigue la confirmación de tu navegador o dispositivo. En **Apariencia**, selecciona el tema que prefieras.
5. Si olvidaste tu contraseña, elige la recuperación en **Iniciar sesión**, escribe el correo y abre el enlace de restablecimiento para elegir una contraseña nueva.

La opción de eliminar la cuenta está en **Perfil** y requiere confirmación. El flujo de compra se puede practicar completo con la cuenta de demostración, que ya está verificada.

### Guardar favoritos y direcciones

1. Para guardar una pieza, abre su ficha e inicia sesión como Cliente. Pulsa **Guardar en favoritos**.
2. Abre `/favoritos` para volver a la ficha o retirar una pieza de la lista.
3. En **Direcciones**, registra calle y número, distrito, provincia, región y, si te sirve para la entrega, una referencia. Puedes editar o quitar direcciones guardadas. Durante el checkout también aparece **Agregar dirección** para un envío.

### Confirmar una compra

1. Abre el carrito, revisa cantidades y pulsa **Continuar a la compra**.
2. En **Confirmar compra**, escribe el nombre y teléfono de contacto. Elige una modalidad activa.
3. Para **Envío**, selecciona una dirección guardada o crea una. Para **Recojo**, revisa las instrucciones de la modalidad seleccionada.
4. Revisa el subtotal, descuentos, entrega y total en soles. Si el sistema detecta un cambio de precio o disponibilidad, vuelve al carrito, ajusta las líneas y consulta el resumen actualizado.
5. Pulsa **Confirmar pedido**. Guarda el código que aparece en el detalle. El pedido queda **Pendiente de pago** y sus unidades se reservan durante **30 minutos**. El detalle indica la hora límite en Lima.

**Ejemplo.** En la demostración, el envío inicial cuesta **S/ 12.50** y el recojo inicial es gratuito. Revisa la tarifa que aparece en tu resumen, ya que el administrador puede cambiarla.

### Probar un pago y consultar el pedido

1. Abre **Mis pedidos**, selecciona el pedido pendiente y pulsa **Realizar pago de prueba** cuando esté disponible.
2. En la demostración usa **Simulador local** y elige una opción.

   | Acción | Resultado |
   | --- | --- |
   | **Aprobar pago** | Confirma el pedido y convierte la reserva en una salida de inventario. |
   | **Rechazar pago** | Registra el rechazo. Puedes reintentar mientras el pedido y su reserva sigan vigentes. |
   | **Cancelar compra** | Cancela el pedido pendiente y libera las unidades. |

3. En un entorno autorizado con Mercado Pago de prueba, usa los datos de prueba que indique el responsable. Si aparece **Continuar verificación**, sigue el paso de autenticación de la tarjeta y espera el resultado en el pedido. Yape requiere estar disponible y habilitado para esa cuenta de prueba. La demostración usa el simulador local y las validaciones con el proveedor siguen pendientes.
4. Vuelve al detalle para revisar **Pagos**, **Productos**, **Seguimiento** y los datos de envío o recojo. Puedes usar **Cancelar pedido** mientras esté pendiente. El vencimiento también libera la reserva. Para volver a comprar después de un pedido cancelado o vencido, crea un pedido nuevo desde el carrito.

Una compra aprobada puede pasar por **Confirmado**, **En preparación**, **Enviado** o **Listo para recojo**, y **Entregado**. Si hay un código de seguimiento registrado, consulta el detalle. Los avisos de compra y seguimiento se dirigen al correo verificado cuando el servicio de correo y su procesamiento están disponibles.

## Administrador

Inicia sesión con una cuenta Administrador verificada y abre `/admin/dashboard`. Usa el menú lateral. En pantallas pequeñas, abre el menú desde la barra superior.

| Módulo | Ruta |
| --- | --- |
| Panel de administración | `/admin/dashboard` |
| Categorías | `/admin/categorias` |
| Productos | `/admin/productos` · `/admin/productos/create` |
| Inventario | `/admin/inventario` · `/admin/inventario/productos/{id}` |
| Publicaciones | `/admin/publicaciones` · `/admin/publicaciones/create` |
| Pedidos | `/admin/pedidos` · `/admin/pedidos/{código}` |
| Modalidades de entrega | `/admin/entregas` |
| Clientes | `/admin/clientes` |
| Reportes | `/admin/reportes` |
| Análisis predictivo | `/admin/analitica` |
| Configuración del negocio | `/admin/negocio` |

El **Panel de administración** permite revisar catálogo, existencias, pedidos e indicadores comerciales. Abre el módulo correspondiente para aplicar filtros o registrar operaciones.

### Crear una categoría y un producto

1. En **Categorías**, escribe el nombre, agrega una descripción si corresponde y pulsa **Crear categoría**. Para corregir una categoría, usa su acción de edición y **Guardar cambios**. La eliminación está disponible para categorías sin productos asociados.
2. En **Productos**, pulsa **Nuevo producto**. Completa nombre, SKU único, categoría, descripción y **Precio normal (S/)**. El SKU admite letras, números, guiones, puntos y guiones bajos y se guarda en mayúsculas.
3. Para usar variantes, pulsa **Agregar variante** y rellena al menos un campo de **Tamaño**, **Color**, **Material** o **Acabado** por fila. Usa combinaciones distintas. Puedes guardar hasta 50 variantes. Si todo el producto comparte un único saldo, deja vacía esta sección.
4. En **Fotografías**, pulsa **Agregar fotografías**. Puedes usar hasta ocho imágenes JPG, PNG o WebP, de hasta 5 MB y 6000 × 6000 píxeles por archivo. En la miniatura elegida, usa **Elegir como principal**. Revisa la galería antes de retirar una imagen.
5. Para ofrecer un precio menor, completa **Precio promocional (S/)**. Debe ser inferior al precio normal. Marca el producto como destacado si quieres que pueda aparecer en la selección de destacados.
6. Guarda como **Borrador** para terminar de preparar la ficha. Para publicarla, completa la descripción, elige **Activo** y pulsa **Guardar producto**. El stock se registra en **Inventario**.
7. Para modificar o retirar una ficha, vuelve al listado, búscala por nombre o SKU y usa **Editar** o **Desactivar**. Puedes filtrar por categoría, estado y destacado. La desactivación retira la ficha de la tienda y conserva su historial de compras.

**Ejemplo.** Crea **Vasija de cerámica** con SKU `VAS-CER-01`, precio normal **S/ 89.00** y promocional **S/ 79.00**. Agrega dos variantes de cerámica con acabados mate y brillante. Guarda el producto y registra las cantidades por separado en Inventario antes de probar su compra.

El sistema conserva variantes con saldo o historial de inventario. Si vas a pasar de un saldo general a existencias por variante, revisa el conteo y las reservas y regulariza primero el saldo general a cero mediante un movimiento documentado.

### Registrar inventario

1. Abre **Inventario**. Busca por nombre o SKU, o filtra por categoría y condición de existencias. Abre el detalle del producto.
2. Revisa **Físico**, **Reservado** y **Disponible**. El disponible es el físico menos lo reservado. Si el producto tiene variantes, elige la combinación exacta que vas a contar o mover.
3. En **Registrar movimiento**, elige **Entrada**, **Salida** o **Ajuste por conteo**.
   - Para una entrada o salida, escribe cuántas unidades entran o salen.
   - Para un ajuste, escribe el **Nuevo saldo físico**, es decir, el total que contaste.
4. Completa el motivo y registra el movimiento. Confirma en el historial la fecha, el cambio de cantidades, el motivo y el responsable.
5. En **Umbral de reposición**, establece el mínimo del producto y pulsa **Guardar mínimo**. Usa el listado y sus indicadores para localizar stock bajo o agotado.

**Ejemplo.** Registra una entrada de **8** unidades de la vasija mate con el motivo «Recepción del taller». Si luego el conteo físico da **7**, registra un ajuste con nuevo saldo **7**. Las salidas y ajustes respetan las unidades reservadas.

### Publicar banners, anuncios y promociones

1. En **Publicaciones**, abre **Nueva publicación** y elige **Banner**, **Anuncio** o **Promoción**.
2. Completa título y descripción. Puedes agregar un enlace interno que empiece por `/` o una URL web válida. Sube una imagen JPG, PNG o WebP de hasta 5 MB y 6000 × 6000 píxeles y escribe un texto alternativo descriptivo. Un banner publicado necesita imagen.
3. Define el **Orden**. Las posiciones menores aparecen primero dentro de su grupo. Usa **Inicio** y **Fin** en hora de Lima si hay una fecha de campaña. El fin debe ser posterior al inicio.
4. Guarda como **Borrador** mientras preparas el contenido. Selecciona **Publicada** para mostrarlo dentro de su periodo de vigencia. Para retirarlo desde el mismo formulario, cambia a **Inactiva**.
5. Abre la portada de ese mismo entorno y verifica que el aviso aparezca cuando corresponda y que su enlace abra el destino correcto.

**Ejemplo.** Crea una promoción **Semana de la cerámica** con enlace `/catalogo?selection=offers`. Configura el precio promocional de las piezas en **Productos**. La publicación da visibilidad a la campaña y el precio de las fichas determina el importe de la compra.

### Gestionar entregas, pedidos y reembolsos

1. En **Modalidades de entrega**, crea o edita una modalidad. Selecciona **Envío** o **Recojo**, indica nombre, costo en soles e instrucciones para el cliente. Marca como activa la modalidad que quieres ofrecer y pulsa **Guardar modalidad**.
2. En **Pedidos**, busca por código o filtra por estado. Abre el detalle y comprueba el pago, los artículos, el contacto y la modalidad.
3. Tras ver el pedido **Confirmado**, elige **En preparación** y pulsa **Actualizar estado**. Cuando el envío salga, elige **Enviado** e indica el seguimiento si lo tienes. Para recojo, usa **Listo para recojo**. Marca **Entregado** cuando se complete la entrega.
4. Para anular una reserva pendiente, elige **Cancelado** si está disponible. Las opciones dependen del estado actual y de la situación del pago.
5. En un sandbox autorizado de Mercado Pago, un pago aprobado elegible muestra **Solicitar reembolso**. Revisa el importe y confirma si corresponde devolver el pago completo. Consulta el resultado en **Pagos**. Cuando una pieza vuelva físicamente y pueda regresar a existencias, registra su entrada o ajuste en **Inventario** con una referencia al pedido.

**Ejemplo.** Para un pedido de recojo aprobado en el simulador, actualiza a **En preparación**, después a **Listo para recojo** y finalmente a **Entregado**. Desde la cuenta Cliente, abre el mismo pedido y comprueba la secuencia en **Seguimiento**.

### Administrar clientes y datos del negocio

1. En **Clientes**, busca por nombre o correo y abre el perfil. Revisa sus datos y el historial de compras. Puedes modificar los campos editables del perfil o gestionar sus direcciones.
2. En **Negocio**, configura el nombre comercial, logotipo, teléfono, correo, ubicación y enlaces a redes sociales. Completa la presentación y las políticas de compra, devoluciones y privacidad.
3. Guarda los cambios y verifica el resultado en `/negocio` y en la tienda. Configura los costos de entrega en **Modalidades de entrega**.

### Consultar reportes y exportar un CSV

1. Abre **Reportes**. Selecciona fechas **Desde** y **Hasta** en hora de Lima. El intervalo máximo es de 366 días.
2. Elige el origen **Reales** o **Sandbox**. Para analizar compras simuladas, usa **Sandbox** en la demostración.
3. Si quieres acotar el análisis, elige estado del pedido, categoría o producto y pulsa **Aplicar filtros**.
4. Compara pedidos y ventas acreditadas, ingresos brutos, reembolsos e ingresos netos. Revisa el gráfico de ventas y **Productos más vendidos**. Los pedidos pendientes o rechazados no aportan ingresos. Abre el detalle de un pedido desde la tabla si necesitas contrastar cifras.
5. Pulsa **Exportar CSV** con los filtros aplicados. Puedes abrir el archivo en una hoja de cálculo o usarlo para conciliar los registros del periodo.

**Ejemplo.** Filtra la fecha de dos compras de demostración, una aprobada y otra rechazada. Comprueba la aprobación en el gráfico de ventas y ambos estados en sus respectivos detalles. Repite la consulta con **Reales** para comprobar que la simulación no suma ingresos en ese origen.

## Análisis predictivo

1. Entra como Administrador en `/admin/analitica`. Revisa la fuente, la fecha de corte en hora de Lima y el estado del entrenamiento.
2. Consulta las proyecciones a **7, 15 y 30 días**. Las ventas se cuentan en pedidos acreditados, los ingresos son brutos en soles y la demanda se expresa en unidades.
3. En el gráfico, elige **Producto** o **Categoría** y selecciona la pieza o el grupo que quieres estudiar. Cambia la serie entre demanda, ventas e ingresos según lo que necesites comparar. La tabla de valores diarios permite consultar cifras puntuales. La tendencia compara los últimos 28 días con los 28 anteriores.
4. En un producto, revisa **Disponible**, el mínimo, el agotamiento estimado y las unidades sugeridas de reposición. La sugerencia usa la demanda a 15 días, el mínimo y el saldo actual. Si decides reponer, registra la entrada cuando recibas las piezas.
5. Consulta el modelo seleccionado y sus métricas **MAE** y **RMSE**. Ambas miden el error de predicción en la unidad de esa serie. Entre resultados comparables, valores menores indican menor error. La evaluación usa bloques cronológicos y muestra la comparación con la repetición semanal.
6. Si aparece **Historial insuficiente**, espera a contar con al menos 150 días desde el primer registro y 20 días con actividad. La demostración permite practicar con historial sintético aislado. También incluye un producto preparado para mostrar ese aviso.

El entrenamiento programado se ejecuta a las **04:15 de Lima** con el programador activo. Si el responsable necesita actualizarlo en el momento, puede lanzar el entrenamiento desde PowerShell con el Python portátil ya preparado y la base correspondiente iniciada. Para la tienda principal usa:

```powershell
. .\scripts\Entorno-Local.ps1
Set-LocalEnvironment
Invoke-LocalCommand $phpExe @('-c', $phpIni, 'artisan', 'predictive:train')
```

Para una demostración existente usa:

```powershell
powershell.exe -NoProfile -ExecutionPolicy RemoteSigned -File .\scripts\Demostracion.ps1 -Accion Analitica
```

## Ejercicio de principio a fin

1. Inicia la **demostración** y entra como Cliente. Busca **Torito de Pucará multicolor**, elige un acabado con unidades disponibles y agrega una unidad.
2. Abre el carrito, confirma el pedido con **Recojo** y toma nota de su código. Abre el simulador y elige **Rechazar pago**. Comprueba que el pedido siga pendiente.
3. Antes del vencimiento, vuelve al mismo pago y elige **Aprobar pago**. Comprueba que el pedido pase a confirmado.
4. En otro perfil de navegador entra como Administrador. Busca el código en **Pedidos**, avanza a **En preparación** y **Listo para recojo** y revisa la salida del acabado correcto en **Inventario**.
5. Abre **Reportes**, filtra la fecha de la compra y selecciona **Sandbox**. Exporta el CSV. En **Análisis predictivo**, compara esa pieza con su categoría. El historial preparado de la demostración alimenta sus pronósticos, mientras el reporte muestra las operaciones registradas.
6. Para ensayar una cancelación, crea otro pedido y usa **Cancelar compra** en el simulador. Revisa que se libere su reserva. Detén la demostración cuando termines.

## Solución de problemas frecuentes

| Situación | Qué comprobar |
| --- | --- |
| El navegador no abre la tienda | Revisa que el servidor esté iniciado y usa el puerto del entorno indicado. Para la tienda principal, mantén su consola HTTP abierta. |
| La cuenta no entra o no abre el panel | Comprueba que estés en el entorno correcto, que el correo corresponda a esa cuenta y que esté verificado. Las contraseñas de demostración vigentes están en el archivo privado de accesos. |
| No llega el correo de recuperación | Averigua si el entorno usa el registro local o un servicio SMTP configurado. Solicita un enlace nuevo si el anterior venció. |
| La tienda no muestra un producto o banner | Verifica el estado del producto y, para publicaciones, el estado, las fechas de Lima y la imagen del banner. |
| Cambió la disponibilidad o el precio | Vuelve al carrito, actualiza la línea y abre de nuevo el resumen. Revisa la variante seleccionada. |
| No aparece el botón de pago | Comprueba que el pedido esté pendiente y que su reserva siga vigente. Usa el simulador de la demostración o consulta al responsable por la disponibilidad del sandbox. |
| El reporte no muestra la compra simulada | Elige **Sandbox**, revisa las fechas de Lima y quita filtros que excluyan el pedido. |
| No aparecen estimaciones predictivas | Revisa la fuente, la última ejecución y el aviso de historial insuficiente. |

Para los detalles técnicos y las validaciones externas pendientes, consulta el [alcance de v1.0.0](PLAN_TECNICO.md#cierre-técnico-de-v100) y el [manual de producción](deploy/PRODUCCION.md).

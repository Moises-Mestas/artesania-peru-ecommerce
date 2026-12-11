# Proyecto: Sistema de comercio electrónico y gestión de un negocio de artesanías

## 1. Descripción general

Desarrollar una plataforma web completa para un negocio de artesanías que permita exhibir y comercializar productos por internet y, al mismo tiempo, administrar las operaciones del negocio desde un panel privado.

El sistema integrará la tienda virtual, el catálogo, el inventario, las publicaciones, los pedidos, los pagos en línea, la gestión de clientes y los reportes. Los cambios realizados por el administrador deberán reflejarse automáticamente en la tienda pública.

No se busca únicamente una página informativa ni una demostración visual, sino un sistema funcional con información persistente y procesos comerciales reales.

## 2. Objetivo

Facilitar la venta de productos artesanales por internet, permitir que los clientes compren de forma sencilla y segura, y brindar al negocio herramientas para controlar sus productos, existencias, ventas y contenido digital desde un único sistema.

## 3. Tipos de usuario

### Visitante
- Explorar la tienda sin iniciar sesión.
- Buscar productos, consultar categorías, precios, fotografías y disponibilidad.
- Consultar promociones y datos de contacto.
- Agregar productos al carrito y acceder al proceso de compra.

### Cliente registrado
- Crear una cuenta, iniciar y cerrar sesión y recuperar su contraseña.
- Gestionar su perfil y direcciones de entrega.
- Consultar el catálogo, guardar favoritos y administrar su carrito.
- Realizar pedidos y pagar por internet.
- Consultar su historial de compras y seguimiento de pedidos.

### Administrador
- Acceder a un panel privado mediante autenticación.
- Gestionar productos, categorías, fotografías, precios y promociones.
- Controlar inventario y movimientos de existencias.
- Crear y administrar publicaciones de la tienda.
- Gestionar clientes, pedidos, ventas y estados de pago.
- Consultar indicadores y reportes.
- Actualizar datos y configuraciones del negocio.

Los clientes no tendrán acceso a las funciones administrativas.

## 4. Módulos del sistema

### 4.1. Tienda virtual

- Página de inicio con identidad visual del negocio.
- Banners de promociones y novedades.
- Catálogo organizado por categorías, como textiles, cerámica, decoración, accesorios y otras categorías configurables.
- Búsqueda por nombre y filtros por categoría, precio y disponibilidad.
- Ficha de producto con fotografías, descripción, precio, variantes y existencias.
- Productos destacados, relacionados y en oferta.
- Favoritos, carrito y acceso al proceso de compra.
- Secciones de información del negocio, contacto, redes sociales y políticas de compra.

### 4.2. Administración de productos

Cada producto deberá poder registrar:

- Nombre y código único de identificación (SKU).
- Categoría.
- Descripción y características artesanales.
- Precio normal y precio promocional.
- Una o varias fotografías, con selección de imagen principal.
- Variantes, cuando corresponda (color, tamaño, material, acabado u otras características).
- Stock por producto o variante.
- Estado: activo, inactivo o agotado.
- Indicador de producto destacado.

El administrador podrá agregar, editar, publicar, desactivar y retirar productos. Los productos con ventas históricas deberán conservar su información asociada a los pedidos.

### 4.3. Inventario

- Registro de existencias disponibles por producto o variante.
- Entradas de stock por producción, reposición o compra.
- Salidas por ventas y otros movimientos autorizados.
- Ajustes de inventario con motivo e historial.
- Alertas de stock bajo y productos agotados.
- Actualización automática de existencias según las operaciones comerciales.
- Reserva y liberación de existencias durante las compras pendientes y cancelaciones, según reglas definidas.
- Prevención de ventas superiores a las existencias disponibles.
- Historial de movimientos con fecha, cantidad, motivo y usuario responsable.

### 4.4. Publicaciones y contenido de la tienda

El administrador deberá poder actualizar la página sin necesidad de modificar código:

- Crear y editar banners, novedades y anuncios.
- Publicar promociones y campañas.
- Seleccionar productos destacados.
- Cargar fotografías y textos.
- Configurar enlaces hacia productos, categorías u ofertas.
- Activar, desactivar y programar publicaciones.
- Definir el orden de aparición de contenidos.
- Actualizar el contenido principal de la tienda.

### 4.5. Carrito de compras

- Agregar y retirar productos.
- Seleccionar variantes y modificar cantidades.
- Consultar existencias y precios actuales.
- Calcular subtotales, descuentos, envío y total en soles peruanos (PEN).
- Mantener el carrito durante la navegación.
- Revisar los datos antes de confirmar la compra.

Los importes y la disponibilidad se deberán validar nuevamente al procesar el pedido.

### 4.6. Pedidos y entregas

- Registrar el pedido con un número único.
- Guardar los productos, variantes, cantidades, precios y total de la compra.
- Registrar datos de contacto, dirección y forma de entrega.
- Permitir al administrador consultar y gestionar pedidos.
- Permitir al cliente consultar el estado de sus compras.
- Gestionar cancelaciones y devoluciones cuando corresponda.

Estados sugeridos del pedido:

1. Pendiente de pago.
2. Pagado / confirmado.
3. En preparación.
4. Enviado o listo para recojo.
5. Entregado.
6. Cancelado.

El negocio podrá configurar las modalidades de envío o recojo y sus respectivos costos.

### 4.7. Pagos en línea

- Permitir pagos con tarjetas de crédito y débito desde la tienda mediante una pasarela de pago compatible con el negocio.
- Mantener una experiencia de compra integrada en la página, cuando la pasarela lo permita.
- Considerar medios adicionales, como Yape, si resultan convenientes para el negocio.
- Procesar compras en soles peruanos.
- Mostrar el resultado del pago y generar una confirmación del pedido.
- Registrar referencias de transacciones y estados de pago: pendiente, aprobado, rechazado y reembolsado.
- Verificar los pagos con el proveedor antes de confirmar ventas.
- Evitar cobros repetidos y actualizaciones duplicadas de inventario.
- No almacenar números de tarjetas ni códigos de seguridad.
- Probar la integración antes de activar cobros reales.

La elección de la pasarela, sus comisiones y los requisitos de afiliación quedan pendientes de decisión.

### 4.8. Gestión de clientes

- Listado de clientes registrados.
- Consulta de datos de contacto e historial de compras.
- Gestión de perfiles y direcciones por cada cliente.
- Control de acceso a la información personal.
- Consulta de pedidos asociados al cliente.

### 4.9. Panel administrativo y reportes

El administrador tendrá un panel central para controlar el negocio, con:

- Total de ventas e ingresos por periodo.
- Pedidos pendientes, pagados, enviados y entregados.
- Productos más vendidos.
- Productos con stock bajo y agotados.
- Resumen de existencias y movimientos.
- Historial de ventas y pagos.
- Filtros por fecha, categoría, producto y estado.
- Accesos a los módulos de catálogo, inventario, publicaciones, pedidos, clientes y configuración.

Los reportes deberán calcularse con información real del sistema, diferenciando los pedidos de los pagos efectivamente confirmados.

### 4.10. Configuración del negocio

- Nombre comercial, logotipo e identidad visual.
- Teléfono, correo y redes sociales.
- Información de contacto y ubicación.
- Moneda, modalidades y costos de entrega.
- Políticas de compra, cambios, devoluciones y privacidad.
- Datos generales y contenidos configurables de la tienda.

## 5. Flujo de una compra

1. El cliente entra a la tienda y explora el catálogo.
2. Selecciona un producto y, si corresponde, una variante.
3. Agrega la cantidad deseada al carrito.
4. Revisa los productos y el total.
5. Ingresa sus datos de envío o selecciona una opción de recojo.
6. El sistema valida precios y disponibilidad.
7. El cliente realiza el pago con la pasarela integrada.
8. El sistema verifica el resultado y confirma el pedido cuando recibe un pago aprobado.
9. El inventario se actualiza sin duplicar movimientos.
10. El administrador prepara y gestiona la entrega.
11. El cliente consulta el seguimiento hasta recibir su compra.

## 6. Diseño e identidad visual

### Tienda pública

- Estética artesanal, moderna, elegante y profesional.
- Identidad inspirada en el trabajo hecho a mano y la cultura local.
- Paleta de tonos naturales: crema, terracota, marrón y blanco, ajustable a la marca.
- Fotografías amplias y protagonistas.
- Navegación clara, categorías visuales y tipografía legible.
- Animaciones discretas, sin perjudicar la experiencia de compra.
- Diseño adaptable a computadoras, tablets y celulares.

### Panel administrativo

- Diseño limpio y funcional con menú lateral.
- Tablas con búsqueda, filtros y acciones claras.
- Indicadores visuales y alertas.
- Formularios de registro y edición fáciles de utilizar.
- Separación visual y funcional respecto de la tienda pública.

## 7. Reglas generales del negocio

- El administrador será responsable de publicar productos y mantener actualizada su información.
- Un usuario cliente no podrá acceder a funciones administrativas ni consultar pedidos ajenos.
- No se confirmarán ventas por encima del stock disponible.
- Ningún pedido se marcará como pagado únicamente por la confirmación visual del cliente.
- El sistema conservará los precios y cantidades del momento de la compra, aunque luego cambie el catálogo.
- Las cancelaciones y devoluciones deberán actualizar las existencias solamente cuando corresponda y sin duplicar movimientos.
- La información comercial deberá persistir entre sesiones y reinicios del sistema.
- Se protegerán los datos personales, las credenciales y las operaciones de administración.
- El sistema deberá admitir crecimiento del catálogo y del volumen de ventas.

## 8. Etapas funcionales propuestas

1. Definición de identidad comercial, requisitos y procesos de venta.
2. Usuarios, autenticación, roles y perfiles.
3. Panel administrativo básico y catálogo de productos.
4. Inventario, existencias y alertas.
5. Publicaciones, promociones y tienda pública.
6. Carrito de compras, pedidos y entregas.
7. Integración y pruebas de pagos en línea.
8. Gestión de clientes, reportes y configuración del negocio.
9. Pruebas integrales, seguridad, revisión visual y preparación para el lanzamiento.

## 9. Resultado esperado

Contar con una tienda de artesanías completa en la que el negocio pueda administrar de forma autónoma sus productos, precios, fotografías, publicaciones, inventario y ventas, y en la que el cliente pueda explorar, seleccionar, comprar, pagar y consultar sus pedidos.

## 10. Alcance de este documento

Este documento describe el planteamiento funcional del proyecto, no su implementación. No establece un lenguaje de programación, framework, motor de base de datos, proveedor de alojamiento ni arquitectura técnica obligatoria. Esas decisiones se podrán tomar posteriormente según las necesidades del negocio, los recursos disponibles y la facilidad de mantenimiento.

Se mantienen como preferencias para un eventual desarrollo: no utilizar Docker y evitar el consumo innecesario de almacenamiento en el disco C. El nombre comercial definitivo, las condiciones de envío, la pasarela de pago y demás detalles específicos del negocio todavía deben definirse.

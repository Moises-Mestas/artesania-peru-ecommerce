# Instrucciones permanentes del proyecto

Estas reglas se aplican a todo el trabajo en **D:\VACACIONES2027\ARTESANIA_ECOMMERCE**.

## Ubicación y herramientas

- Utiliza exclusivamente **D:\VACACIONES2027\ARTESANIA_ECOMMERCE** para los archivos del proyecto y su entorno local. Mantén en D: las herramientas, descargas, dependencias, cachés, temporales, configuraciones, registros, datos y respaldos de PostgreSQL.
- No utilices Docker.
- No instales, descargues ni generes archivos del proyecto o de sus herramientas en C:. La inspección de solo lectura de las herramientas preexistentes se permite para inventariar ubicaciones, configuraciones y versiones.
- Antes de instalar, inicializar o ejecutar herramientas del proyecto, identifica los ejecutables y sus versiones. Comprueba que sus rutas efectivas de escritura y las de los procesos que lancen resuelvan dentro de la raíz del proyecto en D:. Incluye directorios temporales, cachés, configuración de usuario y global, dependencias, credenciales y registros. Revisa enlaces simbólicos y puntos de unión.
- Si una herramienta necesita escribir en C:, detén la operación e informa qué herramienta lo requiere, la ruta y el motivo. Si alguna ruta de escritura sigue sin determinarse, aclárala antes de seguir. Aplica estas reglas también a instaladores, scripts de paquetes, procesos de compilación y pruebas.
- Trabaja con configuraciones aisladas para el proyecto y binarios en D:. Evita cambios globales de PATH, instaladores del sistema y el uso de servicios o clústeres preexistentes en C:.

## Trabajo por etapas

- Define el objetivo y los criterios de aceptación de cada etapa. Verifica y registra las rutas, versiones y resultados pertinentes antes de pasar a la siguiente.
- Mantén la arquitectura acordada con Laravel, React, TypeScript, Inertia.js, Tailwind CSS y PostgreSQL.
- Mantén fuera de Git los secretos, los binarios locales, las dependencias regenerables, los temporales, las cachés, los datos y los respaldos. Versiona las migraciones, los archivos de bloqueo de dependencias y las plantillas de configuración sin credenciales.

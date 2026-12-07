# Gestión Integral de Espacios

Aplicación web desarrollada en PHP, HTML, CSS y MySQL para gestionar fincas, zonas comunes e incidencias de reparación dentro de comunidades de vecinos.

## Versión 2

* El administrador de finca puede incorporar y gestionar empresas de reparaciones registradas: las solicitudes pendientes aparecen primero y se pueden activar, editar (nombre, correo y especialidad) o dar de baja.

* No se puede dar de baja una empresa mientras tenga incidencias abiertas asignadas; primero hay que reasignarlas o cerrarlas.

* Solo las empresas con la cuenta activa se pueden asignar a incidencias. La asignación comprueba que la incidencia corresponda a la finca activa o a otra finca vinculada al administrador de finca.

* La gestión de cuentas de administradores de finca sigue reservada al administrador global.

## Funcionalidades

* Registro de vecinos y alta pública de fincas con datos fiscales.

* Creación, filtrado y seguimiento de incidencias por estado (`Pendiente`, `Asignada`, `En Proceso`, `Finalizada`, `Rechazada`) y prioridad.

* Asignación de incidencias a empresas de reparaciones.

* Panel para empresas de reparaciones: permite actualizar el estado de las solicitudes asignadas, detallar el plan de trabajo, indicar presupuesto y estimar el plazo en días.

* Administrador global: gestión de todas las fincas, zonas o espacios comunes, cuentas de empresas de reparaciones y cuentas de administradores de finca.

* Administrador de finca: puede crear y administrar varias fincas propias, gestionar sus zonas y empresas, y cambiar la finca activa para consultar sus incidencias.

* Gestión de fincas: los administradores autorizados pueden editar y eliminar fincas. El borrado elimina sus zonas y desvincula a sus usuarios, y se bloquea si existen incidencias asociadas.

* La cuota mensual de 10 € del registro público de fincas es únicamente demostrativa: no se realizan cobros ni se piden datos bancarios o de tarjeta.

## Requisitos

* PHP 8.0 o superior, con las extensiones `PDO`, `pdo_mysql` y `mbstring` habilitadas.
* MySQL o MariaDB.
* Apache (o un servidor web compatible con PHP) para ejecutar la aplicación.

## Entorno local y base de datos

1. Arranca Apache y MySQL desde tu entorno local (por ejemplo, XAMPP o DoliWamp).

2. Para crear o restaurar la base de datos, importa [`database/backup/gestion_espacios.sql`](database/backup/gestion_espacios.sql) en MySQL Workbench o phpMyAdmin. Contiene el esquema completo, incluida la tabla `comunidades_administradores`, sus vínculos iniciales y los datos del momento del backup. **El script elimina y recrea las tablas existentes**; úsalo cuando quieras restaurar desde esta copia, no para actualizar una base cuyos datos quieras conservar.

3. Revisa la conexión en [`config/db.php`](config/db.php). Por defecto conecta a `127.0.0.1` en el puerto `3306`, base de datos `gestion_espacios`, usuario `root` y contraseña vacía.

4. Abre el proyecto desde el navegador en tu servidor local, por ejemplo `http://localhost/front_proyecto/`.

## Estructura y funcionamiento

El proyecto funciona mediante renderizado en servidor con PHP y PDO, sin frameworks ni dependencias externas.

| Carpeta / Archivo | Función |
| ----- | ----- |
| `index.php` | Punto de entrada. Delega la redirección de sesión en el controlador de autenticación. |
| `config/db.php` | Establece la conexión PDO con MySQL en `utf8mb4` y modo de errores por excepciones. |
| `core/auth.php` | Gestión de sesión PHP, control de inactividad (timeout de 15 minutos) y funciones de control de acceso por rol (`requerirLogin`, `requerirRol`). |
| `views/_bootstrap.php` | Helpers comunes para las vistas: escape de salida HTML (`h()`), generación de tokens CSRF (`csrfToken()`, `csrfField()`), mensajes flash y validación de acceso en páginas (`exigirRolesVista`). |
| `views/_header.php` / `views/_footer.php` | Plantilla común de cabecera, menú de navegación adaptado al rol del usuario y cierre de página. |
| `views/*.php` | Vistas de la aplicación: inicio de sesión, selección de registro, alta de vecino/finca, paneles de incidencias y empresa, y pantallas de administración. |
| `php/procesar_formulario.php` | Conserva las acciones POST de los formularios, valida CSRF y delega permisos y operaciones en los controladores. |
| `src/Models/` | Modelos PDO con las consultas y transacciones de usuarios, comunidades, espacios e incidencias. |
| `src/Controllers/` | Controladores de autenticación, administración e incidencias; validan permisos y preparan datos para las vistas. |
| `css/style.css` | Hoja de estilos única con variables CSS, diseño responsive y estados visuales para alertas e insignias. |
| `database/backup/gestion_espacios.sql` | Backup completo de la base de datos con estructura, roles y datos iniciales para levantar el proyecto en local. |

### Cómo añadir una nueva acción o pantalla

1. Crea la vista en `views/` incluyendo `_bootstrap.php`, `_header.php` y `_footer.php`, y protege el acceso con `exigirRolesVista([...])`.

2. Incluye `<?= csrfField() ?>` y un campo oculto `accion` en cualquier formulario `POST` que apunte a `../php/procesar_formulario.php`.

3. Registra la vista de retorno y el `case` en `php/procesar_formulario.php`; implementa permisos y validaciones en el controlador y consultas/transacciones en el modelo correspondiente.

4. Si la operación toca varias tablas a la vez, envuélvela en una transacción (`beginTransaction()`, `commit()`, `rollBack()`).

## Acceso de administrador principal

En la base de datos local de desarrollo se utiliza la siguiente cuenta global:

| Campo | Valor |
| ----- | ----- |
| Nombre | `Admin` |
| Correo de acceso | `admin@localhost.es` |
| Contraseña | `123456789` |
| Rol | Administrador |

El inicio de sesión se realiza mediante correo electrónico. Esta contraseña está pensada solo para pruebas en local; conviene cambiarla antes de desplegar la aplicación en otro entorno.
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

### Funciones de los modelos

Los modelos encapsulan las consultas y operaciones sobre la base de datos. Sus métodos principales son:

#### `UsuarioModel`

| Función | Qué hace |
| ----- | ----- |
| `buscarPorEmail($email)` | Busca una cuenta por correo y devuelve sus datos junto con el nombre del rol; devuelve `null` si no existe. |
| `crear($nombre, $apellidos, $email, $passwordHash, $rol, $comunidadId, $estado)` | Crea una cuenta con el rol indicado y devuelve el ID generado. |
| `listarEmpresasReparaciones($todas)` | Lista las empresas de reparaciones; opcionalmente incluye todas las cuentas y ordena primero las pendientes. |
| `listarAdministradoresFinca()` | Lista las cuentas de administradores de finca y el nombre de la finca asociada. |
| `esEmpresaReparaciones($usuarioId)` | Comprueba si la cuenta existe, tiene el rol de empresa de reparaciones y está activa. |
| `actualizarComunidadActiva($usuarioId, $comunidadId)` | Cambia la finca activa de un administrador de finca. |
| `vecinosPendientes($finca)` | Lista las solicitudes pendientes de vecinos de una finca. |
| `resolverVecino($id, $finca, $aprobar)` | Activa o desactiva la solicitud pendiente de un vecino de esa finca. |
| `cuentaActiva($id)` | Comprueba si una cuenta está activa. |
| `actualizarCuenta($id, $rol, $nombre, $apellidos, $email, $estado, $especialidad)` | Actualiza los datos y el estado de una cuenta del rol indicado. |
| `puedeDesactivar($id, $rol)` | Comprueba si se puede desactivar una empresa sin incidencias abiertas o un administrador sin dejar fincas sin otro administrador activo. |
| `obtenerIdRol($nombre)` *(privada)* | Busca el ID de un rol por su nombre; genera un error si el rol no existe. |

#### `IncidenciaModel`

| Función | Qué hace |
| ----- | ----- |
| `listarFiltradas($filtros, $rol, $comunidadId)` | Lista incidencias aplicando filtros de ID, estado y prioridad, y limita por finca salvo para el administrador global. |
| `listarDisponibles($busqueda)` | Busca incidencias pendientes y sin empresa asignada por título o ciudad. |
| `coger($id, $empresa)` | Asigna a una empresa activa una incidencia pendiente que todavía no tenga asignación. |
| `listarAsignadas($empresaId)` | Lista las incidencias asignadas a una empresa, con datos de finca, espacio y persona que las reportó. |
| `crear($titulo, $descripcion, $prioridad, $usuarioId, $espacioId)` | Registra una incidencia nueva en estado `Pendiente`. |
| `buscarParaAsignacion($incidenciaId)` | Obtiene la finca, la empresa asignada y el estado de una incidencia para validar su asignación. |
| `asignarEmpresa($incidenciaId, $empresaId, $anterior)` | Asigna, cambia o retira la empresa de una incidencia y reinicia los datos de respuesta de la empresa. |
| `editar($id, $datos, $finca)` | Edita una incidencia no finalizada ni cancelada, manteniéndola dentro de la finca, y reinicia la prioridad validada. |
| `cancelar($id, $motivo, $finca)` | Cancela una incidencia de la finca y guarda el motivo. |
| `validarPrioridad($id, $prioridad, $usuarioId)` | Registra la prioridad validada por un administrador vinculado a la finca de la incidencia. |
| `actualizarRespuesta($incidenciaId, $empresaId, $estado, $descripcion, $presupuesto, $espera)` | Guarda el estado y la respuesta de la empresa; registra la fecha de cierre si se finaliza. |
| `estaAsignadaA($incidenciaId, $empresaId)` | Comprueba que la incidencia siga asignada a la empresa y no esté cancelada. |

#### `EspacioModel`

| Función | Qué hace |
| ----- | ----- |
| `listarParaGestion($comunidadesIds)` | Lista los espacios con su finca, opcionalmente limitados a las fincas indicadas. |
| `listarParaIncidencia($comunidadId)` | Lista espacios para seleccionar en una incidencia, opcionalmente limitados a una finca. |
| `obtenerComunidadId($espacioId)` | Devuelve el ID de la finca a la que pertenece un espacio, o `null` si no existe. |
| `crear($nombre, $tipo, $comunidadId)` | Crea un espacio asociado a una finca. |

#### `ComunidadModel`

| Función | Qué hace |
| ----- | ----- |
| `listarIdNombre()` | Lista el ID y el nombre de todas las fincas. |
| `listarConConteoUsuarios()` | Lista las fincas con sus datos básicos y el número de usuarios asociados. |
| `listarPorAdministrador($usuarioId)` | Lista las fincas gestionadas por un administrador, con el número de usuarios asociados. |
| `perteneceAAdministrador($comunidadId, $usuarioId)` | Comprueba si una finca está vinculada al administrador indicado. |
| `vincularAdministrador($comunidadId, $usuarioId)` | Vincula un administrador a una finca sin duplicar la relación. |
| `existe($comunidadId)` | Comprueba si existe una finca. |
| `obtenerPorId($comunidadId)` | Devuelve los datos de una finca o `null` si no existe. |
| `crear($datos)` | Crea una finca con nombre, dirección, ciudad y código postal, y devuelve su ID. |
| `actualizar($comunidadId, $datos)` | Actualiza los datos básicos de una finca. |
| `tieneIncidencias($comunidadId)` | Comprueba si hay incidencias asociadas a espacios de la finca. |
| `eliminar($comunidadId)` | Elimina una finca y devuelve si se eliminó un registro. |
| `registrarFincaConAdministrador($datos, $usuarios)` | Registra una finca mediante el alta pública y crea su cuenta de administrador dentro de una transacción. |
| `crearParaAdministrador($usuarioId, $datos, $usuarios)` | Crea y vincula una finca al administrador, y la establece como activa en una transacción. |
| `seleccionarParaAdministrador($usuarioId, $comunidadId, $usuarios)` | Comprueba el vínculo, selecciona la finca activa y confirma los cambios en una transacción. |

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
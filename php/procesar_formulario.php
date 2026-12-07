<?php
declare(strict_types=1);

use App\Controllers\BaseController;

require_once __DIR__ . '/../core/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

$accion = (string) ($_POST['accion'] ?? '');
$vistas = [
    'iniciar_sesion' => 'login.php',
    'registrar_vecino' => 'registro.php',
    'registrar_finca' => 'registro-finca.php',
    'crear_finca' => 'gestionar-fincas.php',
    'editar_finca' => 'gestionar-fincas.php',
    'eliminar_finca' => 'gestionar-fincas.php',
    'seleccionar_finca' => 'gestionar-fincas.php',
    'crear_zona' => 'gestionar-zonas.php',
    'crear_administrador_finca' => 'gestionar-administradores.php',
    'crear_finca_propia' => 'crear-finca-admin.php',
    'crear_incidencia' => 'nueva-incidencia.php',
    'validar_prioridad' => 'panel-incidencias.php',
    'asignar_empresa' => 'panel-incidencias.php',
    'coger_incidencia' => 'panel-empresa.php',
    'responder_incidencia' => 'panel-empresa.php',
    'solicitar_empresa' => 'solicitar-empresa.php',
    'editar_empresa' => 'gestionar-empresas.php',
    'editar_incidencia' => 'panel-incidencias.php',
    'cancelar_incidencia' => 'panel-incidencias.php',
    'aprobar_vecino' => 'gestionar-vecinos.php',
    'cerrar_sesion' => 'login.php',
];
$vista = $vistas[$accion] ?? 'login.php';

if (
    empty($_SESSION['csrf_token'])
    || !hash_equals((string) $_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))
) {
    BaseController::redirigirConMensaje(
        'views/' . $vista,
        'La solicitud caducó. Vuelve a intentarlo.'
    );
}

$controladores = crearControladores($pdo);
try {
    switch ($accion) {
        case 'iniciar_sesion':
            $controladores['auth']->iniciarSesion($_POST);
            break;
        case 'solicitar_empresa':
            $controladores['auth']->solicitarEmpresa($_POST);
            break;
        case 'editar_empresa':
            $controladores['admin']->editarEmpresa($_POST);
            break;
        case 'editar_incidencia':
            $controladores['incidencias']->editar($_POST);
            break;
        case 'cancelar_incidencia':
            $controladores['incidencias']->cancelar($_POST);
            break;
        case 'aprobar_vecino':
            $controladores['admin']->aprobarVecino($_POST);
            break;
        case 'cerrar_sesion':
            $controladores['auth']->cerrarSesion();
            break;
        case 'registrar_vecino':
            $controladores['auth']->registrarVecino($_POST);
            break;
        case 'registrar_finca':
            $controladores['auth']->registrarFinca($_POST);
            break;
        case 'crear_finca':
            $controladores['admin']->crearFinca($_POST);
            break;
        case 'editar_finca':
            $controladores['admin']->editarFinca($_POST);
            break;
        case 'eliminar_finca':
            $controladores['admin']->eliminarFinca($_POST);
            break;
        case 'seleccionar_finca':
            $controladores['admin']->seleccionarFinca($_POST);
            break;
        case 'crear_zona':
            $controladores['admin']->crearZona($_POST);
            break;
        case 'crear_administrador_finca':
            $controladores['admin']->crearAdministradorFinca($_POST);
            break;
        case 'crear_finca_propia':
            $controladores['admin']->crearFincaPropia($_POST);
            break;
        case 'crear_incidencia':
            $controladores['incidencias']->crear($_POST);
            break;
        case 'validar_prioridad':
            $controladores['incidencias']->validarPrioridad($_POST);
            break;
        case 'asignar_empresa':
            $controladores['incidencias']->asignarEmpresa($_POST);
            break;
        case 'coger_incidencia':
            $controladores['incidencias']->coger($_POST);
            break;
        case 'responder_incidencia':
            $controladores['incidencias']->responder($_POST);
            break;
        default:
            BaseController::redirigirConMensaje(
                'views/login.php',
                'La acción solicitada no es válida.'
            );
    }
} catch (Throwable $error) {
    error_log(sprintf('Error procesando la acción "%s": %s', $accion, $error->getMessage()));
    if ($error instanceof PDOException && $error->getCode() === '23000' && $accion === 'eliminar_finca') {
        $mensaje = 'No se puede eliminar la finca porque tiene incidencias asociadas a sus zonas.';
    } elseif ($error instanceof PDOException && $error->getCode() === '23000') {
        $mensaje = 'Ya existe una cuenta con ese correo electrónico o hay datos relacionados.';
    } else {
        $mensaje = 'No se pudo completar la operación. Revisa los datos e inténtalo de nuevo.';
    }
    BaseController::redirigirConMensaje('views/' . $vista, $mensaje);
}

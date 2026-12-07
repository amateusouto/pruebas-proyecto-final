<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const SESSION_TIMEOUT_SEGUNDOS = 900; // 15 minutos de inactividad

function cerrarSesionPorTimeout(string $rutaLogin = 'login.php'): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    header("Location: {$rutaLogin}?timeout=1");
    exit();
}

function requerirLogin(string $rutaLogin = 'login.php'): array
{
    if (!isset($_SESSION['id_usuario'])) {
        header("Location: {$rutaLogin}");
        exit();
    }

    $ahora = time();
    if (isset($_SESSION['ultimo_acceso']) && ($ahora - (int) $_SESSION['ultimo_acceso']) > SESSION_TIMEOUT_SEGUNDOS) {
        cerrarSesionPorTimeout($rutaLogin);
    }

    $_SESSION['ultimo_acceso'] = $ahora;

    return [
        'id_usuario' => (int) $_SESSION['id_usuario'],
        'nombre' => (string) ($_SESSION['nombre'] ?? ''),
        'rol' => (string) ($_SESSION['rol'] ?? 'Vecino'),
        'id_comunidad' => isset($_SESSION['id_comunidad']) ? (int) $_SESSION['id_comunidad'] : null,
    ];
}

function requerirRol(array $rolesPermitidos, string $rutaLogin = 'login.php', string $rutaDestino = 'index.php'): array
{
    $usuario = requerirLogin($rutaLogin);

    if (!in_array($usuario['rol'], $rolesPermitidos, true)) {
        header("Location: {$rutaDestino}?error=" . urlencode('No tienes permisos para acceder a esta sección.'));
        exit();
    }

    return $usuario;
}
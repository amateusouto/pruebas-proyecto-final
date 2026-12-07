<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ComunidadModel;
use App\Models\UsuarioModel;

final class AuthController extends BaseController
{
    public function __construct(
        UsuarioModel $usuarios,
        ComunidadModel $comunidades
    ) {
        parent::__construct($usuarios, $comunidades);
    }

    public function prepararRegistroVecino(): array
    {
        return ['comunidades' => $this->comunidades->listarIdNombre()];
    }

    public function iniciarSesion(array $entrada): void
    {
        $email = trim((string) ($entrada['email'] ?? ''));
        $password = (string) ($entrada['password'] ?? '');
        $usuario = $this->usuarios->buscarPorEmail($email);
        if (!$usuario || !password_verify($password, (string) $usuario['password'])) {
            $this->volverA('login.php', 'Credenciales incorrectas. Revisa tu correo y contraseña.');
        }

        if ($usuario['estado_cuenta'] !== 'activa') {
            $this->volverA('login.php', 'La cuenta aún no está activa.');
        }

        session_regenerate_id(true);
        $_SESSION['id_usuario'] = (int) $usuario['id_usuario'];
        $_SESSION['nombre'] = (string) $usuario['nombre'];
        $_SESSION['email'] = (string) $usuario['email'];
        $_SESSION['rol'] = (string) $usuario['rol'];
        $_SESSION['id_comunidad'] = $usuario['id_comunidad'] !== null
            ? (int) $usuario['id_comunidad']
            : null;
        $_SESSION['ultimo_acceso'] = time();
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $this->redirigirInicio();
    }

    public function redirigirInicio(): void
    {
        if (!isset($_SESSION['id_usuario'])) {
            self::redirigirA('views/login.php');
        }

        $rol = (string) ($_SESSION['rol'] ?? '');
        if ($rol === 'Empresa Reparaciones') {
            self::redirigirA('views/panel-empresa.php');
        }
        if ($rol === 'Administrador de finca') {
            $fincas = $this->comunidades->listarPorAdministrador((int) $_SESSION['id_usuario']);
            if (!$fincas) {
                self::redirigirA('views/crear-finca-admin.php');
            }
            $idsComunidades = array_map(
                static fn (array $finca): int => (int) $finca['id_comunidad'],
                $fincas
            );
            $comunidadActiva = isset($_SESSION['id_comunidad'])
                ? (int) $_SESSION['id_comunidad']
                : null;
            if ($comunidadActiva === null || !in_array($comunidadActiva, $idsComunidades, true)) {
                $comunidadActiva = $idsComunidades[0];
            }
            if (!$this->usuarios->actualizarComunidadActiva((int) $_SESSION['id_usuario'], $comunidadActiva)) {
                throw new \RuntimeException('No se pudo establecer la finca activa de la cuenta.');
            }
            $_SESSION['id_comunidad'] = $comunidadActiva;
        }
        self::redirigirA('views/panel-incidencias.php');
    }

    public function cerrarSesion(): void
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
        self::redirigirA('views/login.php');
    }

    public function solicitarEmpresa(array $entrada): void
    {
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $email = trim((string) ($entrada['email'] ?? ''));
        $password = (string) ($entrada['password'] ?? '');
        if ($nombre === '' || strlen($nombre) > 100 || strlen($email) > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            $this->volverA('solicitar-empresa.php', 'Revisa el nombre, el correo y la contraseña.');
        }
        $this->usuarios->crear($nombre, '', $email, password_hash($password, PASSWORD_DEFAULT), 'Empresa Reparaciones', null, 'pendiente');
        $this->volverA('login.php', 'Solicitud recibida. Podrás acceder cuando se apruebe.', 'success');
    }

    public function registrarVecino(array $entrada): void
    {
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $apellidos = trim((string) ($entrada['apellidos'] ?? ''));
        $email = trim((string) ($entrada['email'] ?? ''));
        $password = (string) ($entrada['password'] ?? '');
        $comunidadId = $this->idPositivo($entrada['id_comunidad'] ?? null);
        if (
            $nombre === '' || strlen($nombre) > 100
            || $apellidos === '' || strlen($apellidos) > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150
            || strlen($password) < 6
            || $comunidadId === null
            || !$this->comunidades->existe($comunidadId)
        ) {
            $this->volverA('registro.php', 'Completa todos los campos con datos válidos.');
        }

        $this->usuarios->crear(
            $nombre,
            $apellidos,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            'Vecino',
            $comunidadId,
            'pendiente'
        );
        $this->volverA('login.php', 'Solicitud recibida. Podrás acceder cuando el administrador de la finca la apruebe.', 'success');
    }

    public function registrarFinca(array $entrada): void
    {
        $datos = [
            'nombre' => trim((string) ($entrada['nombre_finca'] ?? '')),
            'direccion' => trim((string) ($entrada['direccion_finca'] ?? '')),
            'ciudad' => trim((string) ($entrada['ciudad_finca'] ?? '')),
            'codigo_postal' => trim((string) ($entrada['codigo_postal_finca'] ?? '')),
            'razon_social' => trim((string) ($entrada['razon_social'] ?? '')),
            'nif' => trim((string) ($entrada['nif'] ?? '')),
            'direccion_fiscal' => trim((string) ($entrada['direccion_fiscal'] ?? '')),
            'codigo_postal_fiscal' => trim((string) ($entrada['codigo_postal_fiscal'] ?? '')),
            'ciudad_fiscal' => trim((string) ($entrada['ciudad_fiscal'] ?? '')),
            'email_facturacion' => trim((string) ($entrada['email_facturacion'] ?? '')),
            'persona_contacto' => trim((string) ($entrada['persona_contacto'] ?? '')),
            'email' => trim((string) ($entrada['email'] ?? '')),
            'password' => (string) ($entrada['password'] ?? ''),
        ];

        if ($datos['password'] !== (string) ($entrada['confirmar_password'] ?? '')) {
            $this->volverA('registro-finca.php', 'Las contraseñas no coinciden.');
        }
        if (
            $datos['nombre'] === '' || strlen($datos['nombre']) > 150
            || $datos['direccion'] === '' || strlen($datos['direccion']) > 255
            || $datos['ciudad'] === '' || strlen($datos['ciudad']) > 100
            || $datos['codigo_postal'] === '' || strlen($datos['codigo_postal']) > 10
            || $datos['razon_social'] === '' || strlen($datos['razon_social']) > 150
            || $datos['nif'] === '' || strlen($datos['nif']) > 20
            || $datos['direccion_fiscal'] === '' || strlen($datos['direccion_fiscal']) > 255
            || $datos['codigo_postal_fiscal'] === '' || strlen($datos['codigo_postal_fiscal']) > 20
            || $datos['ciudad_fiscal'] === '' || strlen($datos['ciudad_fiscal']) > 100
            || !filter_var($datos['email_facturacion'], FILTER_VALIDATE_EMAIL)
            || strlen($datos['email_facturacion']) > 254
            || $datos['persona_contacto'] === '' || strlen($datos['persona_contacto']) > 150
            || !filter_var($datos['email'], FILTER_VALIDATE_EMAIL) || strlen($datos['email']) > 150
            || strlen($datos['password']) < 8
        ) {
            $this->volverA('registro-finca.php', 'Completa los datos de finca y una contraseña válida.');
        }

        $datos['password_hash'] = password_hash($datos['password'], PASSWORD_DEFAULT);
        unset($datos['password']);
        $this->comunidades->registrarFincaConAdministrador($datos, $this->usuarios);
        $this->volverA(
            'login.php',
            'Finca registrada en modo demostración. No se ha realizado ningún cobro.',
            'success'
        );
    }
}

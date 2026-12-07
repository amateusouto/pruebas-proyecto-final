<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ComunidadModel;
use App\Models\EspacioModel;
use App\Models\UsuarioModel;

final class AdminController extends BaseController
{
    public function __construct(
        UsuarioModel $usuarios,
        ComunidadModel $comunidades,
        private EspacioModel $espacios
    ) {
        parent::__construct($usuarios, $comunidades);
    }

    public function prepararFincas(array $consulta = []): array
    {
        $usuario = $this->exigirRol(['Administrador', 'Administrador de finca']);
        $fincas = $usuario['rol'] === 'Administrador'
            ? $this->comunidades->listarConConteoUsuarios()
            : $this->comunidades->listarPorAdministrador($usuario['id_usuario']);
        foreach ($fincas as &$finca) {
            $finca['activa'] = (int) $finca['id_comunidad'] === $usuario['id_comunidad'];
        }
        unset($finca);

        $fincaEditar = null;
        if (array_key_exists('editar', $consulta)) {
            $comunidadId = $this->idPositivo($consulta['editar']);
            if ($comunidadId === null) {
                $this->volverA('gestionar-fincas.php', 'Selecciona una finca válida para editar.');
            }
            $fincaEditar = $this->comunidades->obtenerPorId($comunidadId);
            if ($fincaEditar === null || !$this->puedeGestionarFinca($usuario, $comunidadId)) {
                $this->volverA('gestionar-fincas.php', 'La finca no existe o no tienes permiso para editarla.');
            }
        }

        return [
            'usuario' => $usuario,
            'fincas' => $fincas,
            'fincaEditar' => $fincaEditar,
        ];
    }

    public function prepararZonas(): array
    {
        $usuario = $this->exigirRol(['Administrador', 'Administrador de finca']);
        $fincas = $usuario['rol'] === 'Administrador'
            ? $this->comunidades->listarIdNombre()
            : $this->comunidades->listarPorAdministrador($usuario['id_usuario']);
        $comunidadesIds = $usuario['rol'] === 'Administrador'
            ? null
            : array_map(
                static fn (array $finca): int => (int) $finca['id_comunidad'],
                $fincas
            );
        return [
            'usuario' => $usuario,
            'fincas' => $fincas,
            'zonas' => $this->espacios->listarParaGestion($comunidadesIds),
        ];
    }

    public function prepararEmpresas(): array
    {
        $usuario = $this->exigirRol(['Administrador', 'Administrador de finca']);
        return [
            'usuario' => $usuario,
            'empresas' => $this->usuarios->listarEmpresasReparaciones(true),
        ];
    }

    public function prepararAdministradores(): array
    {
        $usuario = $this->exigirRol(['Administrador']);
        return [
            'usuario' => $usuario,
            'administradores' => $this->usuarios->listarAdministradoresFinca(),
        ];
    }

    public function prepararFincaPropia(): array
    {
        return [
            'usuario' => $this->exigirRol(['Administrador de finca'], true),
        ];
    }

    public function crearFinca(array $entrada): void
    {
        $usuario = $this->exigirRol(['Administrador', 'Administrador de finca']);
        $datos = $this->datosFincaBasicos($entrada);
        if ($datos === null) {
            $this->volverA('gestionar-fincas.php', 'El nombre y la dirección son obligatorios.');
        }
        if ($usuario['rol'] === 'Administrador de finca') {
            $_SESSION['id_comunidad'] = $this->comunidades->crearParaAdministrador(
                $usuario['id_usuario'],
                $datos,
                $this->usuarios
            );
        } else {
            $this->comunidades->crear($datos);
        }
        $this->volverA('gestionar-fincas.php', 'Finca guardada correctamente.', 'success');
    }

    public function editarFinca(array $entrada): void
    {
        $usuario = $this->exigirRol(['Administrador', 'Administrador de finca']);
        $comunidadId = $this->idPositivo($entrada['id_comunidad'] ?? null);
        if ($comunidadId === null) {
            $this->volverA('gestionar-fincas.php', 'Selecciona una finca válida para editar.');
        }
        if (
            $this->comunidades->obtenerPorId($comunidadId) === null
            || !$this->puedeGestionarFinca($usuario, $comunidadId)
        ) {
            $this->volverA('gestionar-fincas.php', 'La finca no existe o no tienes permiso para editarla.');
        }
        $datos = $this->datosFincaBasicos($entrada);
        if ($datos === null) {
            $this->volverA(
                'gestionar-fincas.php?editar=' . $comunidadId,
                'El nombre y la dirección son obligatorios.'
            );
        }
        if (!$this->comunidades->actualizar($comunidadId, $datos)) {
            $this->volverA('gestionar-fincas.php', 'No se pudo actualizar la finca.');
        }
        $this->volverA('gestionar-fincas.php', 'Finca actualizada correctamente.', 'success');
    }

    public function eliminarFinca(array $entrada): void
    {
        $usuario = $this->exigirRol(['Administrador', 'Administrador de finca']);
        $comunidadId = $this->idPositivo($entrada['id_comunidad'] ?? null);
        if ($comunidadId === null) {
            $this->volverA('gestionar-fincas.php', 'Selecciona una finca válida para eliminar.');
        }
        if (
            $this->comunidades->obtenerPorId($comunidadId) === null
            || !$this->puedeGestionarFinca($usuario, $comunidadId)
        ) {
            $this->volverA('gestionar-fincas.php', 'La finca no existe o no tienes permiso para eliminarla.');
        }
        if ($this->comunidades->tieneIncidencias($comunidadId)) {
            $this->volverA(
                'gestionar-fincas.php',
                'No se puede eliminar la finca porque tiene incidencias registradas en sus zonas.'
            );
        }
        if (!$this->comunidades->eliminar($comunidadId)) {
            $this->volverA('gestionar-fincas.php', 'No se pudo eliminar la finca.');
        }

        if (
            $usuario['rol'] === 'Administrador de finca'
            && $usuario['id_comunidad'] === $comunidadId
        ) {
            $fincasRestantes = $this->comunidades->listarPorAdministrador($usuario['id_usuario']);
            $comunidadActiva = $fincasRestantes
                ? (int) $fincasRestantes[0]['id_comunidad']
                : null;
            if (!$this->usuarios->actualizarComunidadActiva($usuario['id_usuario'], $comunidadActiva)) {
                throw new \RuntimeException('No se pudo actualizar la finca activa tras eliminar la finca.');
            }
            $_SESSION['id_comunidad'] = $comunidadActiva;
        }

        $this->volverA('gestionar-fincas.php', 'Finca eliminada correctamente.', 'success');
    }

    public function crearZona(array $entrada): void
    {
        $usuario = $this->exigirRol(['Administrador', 'Administrador de finca']);
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $tipo = trim((string) ($entrada['tipo'] ?? ''));
        $comunidadId = $this->idPositivo($entrada['id_comunidad'] ?? null);
        if (
            $nombre === '' || strlen($nombre) > 100 || strlen($tipo) > 100
            || $comunidadId === null || !$this->comunidades->existe($comunidadId)
            || (
                $usuario['rol'] === 'Administrador de finca'
                && !$this->comunidades->perteneceAAdministrador($comunidadId, $usuario['id_usuario'])
            )
        ) {
            $this->volverA('gestionar-zonas.php', 'Indica el nombre de la zona y selecciona una finca válida.');
        }
        $this->espacios->crear($nombre, $tipo ?: null, $comunidadId);
        $this->volverA('gestionar-zonas.php', 'Zona guardada correctamente.', 'success');
    }

    public function crearAdministradorFinca(array $entrada): void
    {
        $this->exigirRol(['Administrador']);
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $apellidos = trim((string) ($entrada['apellidos'] ?? ''));
        $email = trim((string) ($entrada['email'] ?? ''));
        $password = (string) ($entrada['password'] ?? '');
        if (
            $nombre === '' || strlen($nombre) > 100
            || $apellidos === '' || strlen($apellidos) > 150
            || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150
            || strlen($password) < 8
        ) {
            $this->volverA(
                'gestionar-administradores.php',
                'Completa todos los campos y utiliza una contraseña de al menos 8 caracteres.'
            );
        }
        $this->usuarios->crear(
            $nombre,
            $apellidos,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            'Administrador de finca'
        );
        $this->volverA(
            'gestionar-administradores.php',
            'Cuenta creada. El administrador registrará su finca al iniciar sesión.',
            'success'
        );
    }

    public function crearFincaPropia(array $entrada): void
    {
        $usuario = $this->exigirRol(['Administrador de finca'], true);
        $datos = $this->datosFincaBasicos($entrada);
        if ($datos === null) {
            $this->volverA('crear-finca-admin.php', 'El nombre y la dirección son obligatorios.');
        }

        $comunidadId = $this->comunidades->crearParaAdministrador(
            $usuario['id_usuario'],
            $datos,
            $this->usuarios
        );
        $_SESSION['id_comunidad'] = $comunidadId;
        $this->volverA('panel-incidencias.php', 'Tu finca se ha creado correctamente.', 'success');
    }

    public function seleccionarFinca(array $entrada): void
    {
        $usuario = $this->exigirRol(['Administrador de finca']);
        $comunidadId = $this->idPositivo($entrada['id_comunidad'] ?? null);
        if (
            $comunidadId === null
            || !$this->comunidades->perteneceAAdministrador($comunidadId, $usuario['id_usuario'])
        ) {
            $this->volverA('gestionar-fincas.php', 'No puedes seleccionar una finca que no administres.');
        }
        $this->comunidades->seleccionarParaAdministrador(
            $usuario['id_usuario'],
            $comunidadId,
            $this->usuarios
        );
        $_SESSION['id_comunidad'] = $comunidadId;
        $this->volverA('gestionar-fincas.php', 'Finca activa actualizada.', 'success');
    }

    public function prepararVecinos(): array
    {
        $usuario = $this->exigirRol(['Administrador de finca']);
        return ['usuario' => $usuario, 'vecinos' => $this->usuarios->vecinosPendientes($usuario['id_comunidad'])];
    }

    public function aprobarVecino(array $entrada): void
    {
        $usuario = $this->exigirRol(['Administrador de finca']);
        $id = $this->idPositivo($entrada['id_usuario'] ?? null);
        if ($id === null || !$this->comunidades->existe($usuario['id_comunidad'])) {
            $this->volverA('gestionar-vecinos.php', 'Selecciona un vecino de una finca activa.');
        }
        $this->usuarios->resolverVecino($id, $usuario['id_comunidad'], ($entrada['aprobar'] ?? '') === '1');
        $this->volverA('gestionar-vecinos.php', 'Solicitud revisada.', 'success');
    }

    public function editarEmpresa(array $entrada): void
    {
        $this->editarCuenta($entrada);
    }

    private function editarCuenta(array $entrada): void
    {
        $rol = 'Empresa Reparaciones';
        $vista = 'gestionar-empresas.php';
        $this->exigirRol(['Administrador', 'Administrador de finca']);
        $id = $this->idPositivo($entrada['id_usuario'] ?? null);
        $nombre = trim((string) ($entrada['nombre'] ?? ''));
        $apellidos = '';
        $email = trim((string) ($entrada['email'] ?? ''));
        $estado = (string) ($entrada['estado'] ?? '');
        if ($id === null || $nombre === '' || strlen($nombre) > 100 || strlen($apellidos) > 150
            || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || !in_array($estado, ['activa', 'desactivada'], true)) {
            $this->volverA($vista, 'Revisa los datos de la cuenta.');
        }
        if ($estado === 'desactivada' && !$this->usuarios->puedeDesactivar($id, $rol)) {
            $this->volverA($vista, 'Reasigna primero las incidencias abiertas o las fincas que dependen de esta cuenta.');
        }
        $especialidad = trim((string) ($entrada['especialidad'] ?? ''));
        if (mb_strlen($especialidad) > 150) {
            $this->volverA($vista, 'La especialidad no puede superar 150 caracteres.');
        }
        $this->usuarios->actualizarCuenta($id, $rol, $nombre, $apellidos, $email, $estado, $especialidad);
        $this->volverA($vista, 'Cuenta actualizada.', 'success');
    }

    private function datosFincaBasicos(array $entrada): ?array
    {
        $datos = [
            'nombre' => trim((string) ($entrada['nombre'] ?? '')),
            'direccion' => trim((string) ($entrada['direccion'] ?? '')),
            'ciudad' => trim((string) ($entrada['ciudad'] ?? '')),
            'codigo_postal' => trim((string) ($entrada['codigo_postal'] ?? '')),
        ];
        if (
            $datos['nombre'] === '' || strlen($datos['nombre']) > 150
            || $datos['direccion'] === '' || strlen($datos['direccion']) > 255
            || strlen($datos['ciudad']) > 100 || strlen($datos['codigo_postal']) > 10
        ) {
            return null;
        }
        return $datos;
    }

    private function puedeGestionarFinca(array $usuario, int $comunidadId): bool
    {
        return $usuario['rol'] === 'Administrador'
            || (
                $usuario['rol'] === 'Administrador de finca'
                && $this->comunidades->perteneceAAdministrador($comunidadId, $usuario['id_usuario'])
            );
    }
}

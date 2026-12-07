<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ComunidadModel;
use App\Models\UsuarioModel;

abstract class BaseController
{
    protected UsuarioModel $usuarios;
    protected ComunidadModel $comunidades;

    protected function __construct(UsuarioModel $usuarios, ComunidadModel $comunidades)
    {
        $this->usuarios = $usuarios;
        $this->comunidades = $comunidades;
    }

    protected function exigirRol(array $roles, bool $permitirFincaSinVincular = false): array
    {
        $usuario = \requerirLogin(self::rutaProyecto('views/login.php'));
        if (!$this->usuarios->cuentaActiva($usuario['id_usuario'])) {
            $_SESSION = [];
            self::redirigirConMensaje('views/login.php', 'La cuenta no está activa.');
        }
        if (!in_array($usuario['rol'], $roles, true)) {
            self::redirigirConMensaje('index.php', 'No tienes permisos para acceder a esta sección.');
        }

        if ($usuario['rol'] === 'Administrador de finca') {
            $fincas = $this->comunidades->listarPorAdministrador($usuario['id_usuario']);
            if (!$fincas && !$permitirFincaSinVincular) {
                self::redirigirA('views/crear-finca-admin.php');
            }

            if ($fincas) {
                $idsComunidades = array_map(
                    static fn (array $finca): int => (int) $finca['id_comunidad'],
                    $fincas
                );
                $comunidadActiva = $usuario['id_comunidad'];
                if ($comunidadActiva === null || !in_array($comunidadActiva, $idsComunidades, true)) {
                    $comunidadActiva = $idsComunidades[0];
                }
                if (!$this->usuarios->actualizarComunidadActiva($usuario['id_usuario'], $comunidadActiva)) {
                    throw new \RuntimeException('No se pudo establecer la finca activa de la cuenta.');
                }
                $_SESSION['id_comunidad'] = $comunidadActiva;
                $usuario['id_comunidad'] = $comunidadActiva;
            } else {
                $usuario['id_comunidad'] = null;
                $_SESSION['id_comunidad'] = null;
            }
        }

        return $usuario;
    }

    protected function idPositivo(mixed $valor): ?int
    {
        $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }

    protected function volverA(string $vista, string $mensaje, string $tipo = 'error'): void
    {
        self::redirigirConMensaje('views/' . $vista, $mensaje, $tipo);
    }

    public static function redirigirConMensaje(
        string $ruta,
        string $mensaje,
        string $tipo = 'error'
    ): void {
        $_SESSION['flash'] = ['mensaje' => $mensaje, 'tipo' => $tipo];
        self::redirigirA($ruta);
    }

    public static function redirigirA(string $ruta): void
    {
        header('Location: ' . self::rutaProyecto($ruta));
        exit;
    }

    private static function rutaProyecto(string $ruta): string
    {
        $directorio = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
        $partes = array_values(array_filter(explode('/', trim($directorio, '/')), 'strlen'));
        if ($partes && in_array(end($partes), ['php', 'views'], true)) {
            array_pop($partes);
        }
        $base = $partes ? '/' . implode('/', $partes) : '';
        return $base . '/' . ltrim($ruta, '/');
    }
}

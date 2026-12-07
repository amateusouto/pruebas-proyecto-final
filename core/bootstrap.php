<?php
declare(strict_types=1);

require_once __DIR__ . '/autoload.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\IncidenciaController;
use App\Models\ComunidadModel;
use App\Models\EspacioModel;
use App\Models\IncidenciaModel;
use App\Models\UsuarioModel;

function crearControladores(PDO $pdo): array
{
    $usuarios = new UsuarioModel($pdo);
    $comunidades = new ComunidadModel($pdo);
    $espacios = new EspacioModel($pdo);

    return [
        'auth' => new AuthController($usuarios, $comunidades),
        'admin' => new AdminController($usuarios, $comunidades, $espacios),
        'incidencias' => new IncidenciaController(
            new IncidenciaModel($pdo),
            $usuarios,
            $comunidades,
            $espacios
        ),
    ];
}

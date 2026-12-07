<?php
declare(strict_types=1);

require_once __DIR__ . '/core/auth.php';

if (!isset($_SESSION['id_usuario'])) {
    header('Location: views/login.php');
    exit;
}

require_once __DIR__ . '/core/bootstrap.php';
$controladores = crearControladores($pdo);
$controladores['auth']->redirigirInicio();
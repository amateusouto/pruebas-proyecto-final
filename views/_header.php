<?php
$active = $active ?? '';
$usuario = $usuario ?? null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($titulo ?? 'Gestión Integral de Espacios') ?></title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
  <header class="site-header">
    <div>
      <a class="brand" href="../index.php">Gestión Integral de Espacios</a>
      <div class="site-subtitle"><?= h($subtitulo ?? '') ?></div>
    </div>
    <?php if ($usuario): ?>
      <div class="session-summary">
        <strong class="user-greeting"><?= h($usuario['nombre']) ?></strong>
        <span class="badge"><?= h($usuario['rol']) ?></span>
        <form action="../php/procesar_formulario.php" method="post">
          <?= csrfField() ?>
          <input type="hidden" name="accion" value="cerrar_sesion">
          <button class="btn btn-secondary" type="submit">Cerrar sesión</button>
        </form>
      </div>
    <?php endif; ?>
  </header>

  <main class="page-shell">
    <?php if ($usuario): ?>
      <nav class="site-nav" aria-label="Navegación principal">
        <?php if (in_array($usuario['rol'], ['Vecino', 'Administrador de finca'], true)): ?>
          <a href="panel-incidencias.php"<?= $active === 'incidencias' ? ' aria-current="page"' : '' ?>>Incidencias</a>
          <a href="nueva-incidencia.php"<?= $active === 'nueva' ? ' aria-current="page"' : '' ?>>Nueva incidencia</a>
        <?php endif; ?>
        <?php if (in_array($usuario['rol'], ['Administrador', 'Administrador de finca'], true)): ?>
          <a href="gestionar-fincas.php"<?= $active === 'fincas' ? ' aria-current="page"' : '' ?>>Gestionar fincas</a>
          <a href="gestionar-zonas.php"<?= $active === 'zonas' ? ' aria-current="page"' : '' ?>>Gestionar zonas</a>
          <?php if ($usuario['rol'] === 'Administrador'): ?>
            <a href="gestionar-empresas.php"<?= $active === 'empresas' ? ' aria-current="page"' : '' ?>>Gestionar empresas</a>
          <?php endif; ?>
        <?php endif; ?>
        <?php if ($usuario['rol'] === 'Administrador'): ?>
          <a href="panel-incidencias.php">Consultar incidencias</a>
          <a href="gestionar-administradores.php"<?= $active === 'administradores' ? ' aria-current="page"' : '' ?>>Administradores de finca</a>
        <?php endif; ?>
        <?php if ($usuario['rol'] === 'Administrador de finca'): ?>
          <a href="gestionar-vecinos.php">Solicitudes de vecinos</a>
        <?php endif; ?>
        <?php if ($usuario['rol'] === 'Empresa Reparaciones'): ?>
          <a href="panel-empresa.php" aria-current="page">Solicitudes asignadas</a>
        <?php endif; ?>
      </nav>
    <?php endif; ?>
    <?php mostrarFlash(); ?>

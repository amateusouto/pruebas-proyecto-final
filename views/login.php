<?php
require_once __DIR__ . '/_bootstrap.php';

if (isset($_SESSION['id_usuario'])) {
    header('Location: ../index.php');
    exit;
}

$titulo = 'Iniciar sesión — Gestión Integral de Espacios';
$subtitulo = 'Gestión de incidencias y espacios comunes';
require __DIR__ . '/_header.php';
?>
<section class="panel panel--narrow">
  <h1>Iniciar sesión</h1>
  <p>Accede a tu comunidad para consultar y gestionar las incidencias.</p>
  <form action="../php/procesar_formulario.php" method="post">
    <?= csrfField() ?>
    <input type="hidden" name="accion" value="iniciar_sesion">
    <div class="form-group">
      <label for="email">Correo electrónico</label>
      <input type="email" id="email" name="email" autocomplete="email" required>
    </div>
    <div class="form-group">
      <label for="password">Contraseña</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Entrar</button>
  </form>
  <p class="form-footer">¿No tienes cuenta? <a href="crear-cuenta.php">Crear cuenta</a></p>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

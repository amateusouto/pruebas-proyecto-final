<?php
require_once __DIR__ . '/_bootstrap.php';
$datos = $controladores['auth']->prepararRegistroVecino();
extract($datos, EXTR_SKIP);
$titulo = 'Crear cuenta de vecino — Gestión Integral de Espacios';
$subtitulo = 'Registro de vecino';
require __DIR__ . '/_header.php';
?>
<section class="panel panel--narrow">
  <h1>Crear cuenta de vecino</h1>
  <p>Registra tus datos y selecciona tu comunidad.</p>
  <form action="../php/procesar_formulario.php" method="post">
    <?= csrfField() ?>
    <input type="hidden" name="accion" value="registrar_vecino">
    <div class="form-group">
      <label for="nombre">Nombre</label>
      <input type="text" id="nombre" name="nombre" maxlength="100" required>
    </div>
    <div class="form-group">
      <label for="apellidos">Apellidos</label>
      <input type="text" id="apellidos" name="apellidos" maxlength="150" required>
    </div>
    <div class="form-group">
      <label for="email">Correo electrónico</label>
      <input type="email" id="email" name="email" maxlength="150" required>
    </div>
    <div class="form-group">
      <label for="id_comunidad">Comunidad</label>
      <select id="id_comunidad" name="id_comunidad" required>
        <option value="">-- Selecciona tu comunidad --</option>
        <?php foreach ($comunidades as $comunidad): ?>
          <option value="<?= (int) $comunidad['id_comunidad'] ?>"><?= h((string) $comunidad['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label for="password">Contraseña (mínimo 6 caracteres)</label>
      <input type="password" id="password" name="password" minlength="6" required>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Registrarse</button>
  </form>
  <p class="form-footer">¿Ya tienes cuenta? <a href="login.php">Inicia sesión</a></p>
  <p class="form-footer">¿Representas a una finca? <a href="registro-finca.php">Crear cuenta de finca</a></p>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

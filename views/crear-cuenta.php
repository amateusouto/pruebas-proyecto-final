<?php
require_once __DIR__ . '/_bootstrap.php';
$titulo = 'Crear cuenta — Gestión Integral de Espacios';
$subtitulo = 'Selecciona el tipo de cuenta';
require __DIR__ . '/_header.php';
?>
<section class="panel panel--narrow">
  <h1>Crear cuenta</h1>
  <p>Elige cómo quieres registrarte.</p>
  <div class="button-row">
    <a class="btn btn-primary" href="registro.php">Soy vecino</a>
    <a class="btn btn-secondary" href="solicitar-empresa.php">Soy una empresa</a>
    <a class="btn btn-secondary" href="registro-finca.php">Represento a una finca</a>
  </div>
  <p class="form-footer"><a href="login.php">Volver a iniciar sesión</a></p>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

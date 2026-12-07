<?php
require_once __DIR__ . '/_bootstrap.php';
$titulo = 'Solicitar alta de empresa';
require __DIR__ . '/_header.php';
?>
<section class="panel panel--narrow">
  <h1>Solicitar alta de empresa</h1>
  <form method="post" action="../php/procesar_formulario.php" class="card">
    <?= csrfField() ?>
    <input type="hidden" name="accion" value="solicitar_empresa">
    <div class="form-group"><label for="nombre">Nombre</label><input id="nombre" name="nombre" maxlength="100" required></div>
    <div class="form-group"><label for="email">Correo</label><input id="email" name="email" type="email" maxlength="150" required></div>
    <div class="form-group"><label for="password">Contraseña</label><input id="password" name="password" type="password" minlength="8" required></div>
    <button class="btn btn-primary">Enviar solicitud</button>
  </form>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
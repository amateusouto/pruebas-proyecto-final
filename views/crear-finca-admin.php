<?php
require_once __DIR__ . '/_bootstrap.php';
$datos = $controladores['admin']->prepararFincaPropia();
extract($datos, EXTR_SKIP);
$titulo = 'Crear finca — Gestión Integral de Espacios';
$subtitulo = 'Configuración inicial de tu finca';
require __DIR__ . '/_header.php';
?>
<section class="panel panel--narrow">
  <h1>Registra tu finca</h1>
  <p>Completa estos datos para añadir una finca a tu cuenta. Podrás administrar varias comunidades.</p>
  <form action="../php/procesar_formulario.php" method="post" class="card">
    <?= csrfField() ?>
    <input type="hidden" name="accion" value="crear_finca_propia">
    <div class="form-group"><label for="nombre">Nombre de la finca</label><input id="nombre" name="nombre" maxlength="150" required></div>
    <div class="form-group"><label for="direccion">Dirección</label><input id="direccion" name="direccion" maxlength="255" required></div>
    <div class="form-group"><label for="ciudad">Ciudad (opcional)</label><input id="ciudad" name="ciudad" maxlength="100"></div>
    <div class="form-group"><label for="codigo_postal">Código postal (opcional)</label><input id="codigo_postal" name="codigo_postal" maxlength="10"></div>
    <button type="submit" class="btn btn-primary">Añadir finca</button>
  </form>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

<?php
require_once __DIR__ . '/_bootstrap.php';
$datos = $controladores['incidencias']->prepararNueva();
extract($datos, EXTR_SKIP);
$titulo = 'Nueva incidencia — Gestión Integral de Espacios';
$subtitulo = 'Incidencias y espacios comunes';
$active = 'nueva';
require __DIR__ . '/_header.php';
?>
<section class="panel panel--narrow">
  <h1>Nueva incidencia</h1>
  <p>Indica qué ocurre y en qué zona común se ha detectado.</p>
  <form action="../php/procesar_formulario.php" method="post">
    <?= csrfField() ?>
    <input type="hidden" name="accion" value="crear_incidencia">
    <div class="form-group">
      <label for="titulo">Título de la incidencia</label>
      <input type="text" id="titulo" name="titulo" minlength="5" maxlength="150" required>
    </div>
    <div class="form-group">
      <label for="descripcion">Descripción detallada</label>
      <textarea id="descripcion" name="descripcion" rows="4" required></textarea>
    </div>
    <div class="form-group">
      <label for="prioridad">Prioridad</label>
      <select id="prioridad" name="prioridad">
        <option value="Baja">Baja</option><option value="Media" selected>Media</option>
        <option value="Alta">Alta</option><option value="Urgente">Urgente</option>
      </select>
    </div>
    <div class="form-group">
      <label for="id_espacio">Zona o espacio afectado</label>
      <select id="id_espacio" name="id_espacio" required>
        <option value="">-- Selecciona una zona o espacio --</option>
        <?php foreach ($espacios as $espacio): ?>
          <option value="<?= (int) $espacio['id_espacio'] ?>">
            <?= h((string) $espacio['nombre']) ?> (<?= h((string) $espacio['comunidad']) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary btn-block">Enviar incidencia</button>
  </form>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

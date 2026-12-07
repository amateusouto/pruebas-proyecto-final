<?php
require_once __DIR__ . '/_bootstrap.php';
$datos = $controladores['incidencias']->prepararPanelEmpresa($_GET);
extract($datos, EXTR_SKIP);
$titulo = 'Solicitudes asignadas — Gestión Integral de Espacios';
$subtitulo = 'Solicitudes de reparación asignadas';
require __DIR__ . '/_header.php';
?>
<section class="panel">
  <h1>Solicitudes asignadas</h1>
  <p>Actualiza el estado e indica el plan de reparación, presupuesto y plazo estimado.</p>
  <?php if (!$incidencias): ?>
    <div class="card empty-state"><p>No tienes solicitudes asignadas en este momento.</p></div>
  <?php else: ?>
    <div class="stack">
      <?php foreach ($incidencias as $incidencia): ?>
        <article class="card repair-card">
          <div class="toolbar">
            <div><h2>#<?= (int) $incidencia['id_incidencia'] ?> · <?= h((string) $incidencia['titulo']) ?></h2>
              <span class="badge"><?= h((string) $incidencia['estado']) ?></span></div>
            <span><?= h((string) $incidencia['fecha']) ?></span>
          </div>
          <dl class="repair-details">
            <div><dt>Comunidad</dt><dd><?= h((string) $incidencia['comunidad']) ?></dd></div>
            <div><dt>Zona</dt><dd><?= h((string) $incidencia['espacio']) ?></dd></div>
            <div><dt>Prioridad</dt><dd><?= h((string) $incidencia['prioridad']) ?></dd></div>
            <div><dt>Reportado por</dt><dd><?= h((string) $incidencia['reportado_por']) ?></dd></div>
          </dl>
          <p><strong>Descripción:</strong><br><?= nl2br(h((string) $incidencia['descripcion'])) ?></p>
          <?php if (!in_array($incidencia['estado'], ['Cancelada', 'Finalizada'], true)): ?>
          <form action="../php/procesar_formulario.php" method="post">
            <?= csrfField() ?>
            <input type="hidden" name="accion" value="responder_incidencia">
            <input type="hidden" name="id_incidencia" value="<?= (int) $incidencia['id_incidencia'] ?>">
            <h3>Actualizar respuesta</h3>
            <div class="form-grid">
              <div class="form-group"><label for="estado-<?= (int) $incidencia['id_incidencia'] ?>">Estado</label>
                <select id="estado-<?= (int) $incidencia['id_incidencia'] ?>" name="estado" required>
                  <?php foreach (['Asignada', 'En Proceso', 'Finalizada', 'Rechazada'] as $estado): ?>
                    <option value="<?= h($estado) ?>"<?= $incidencia['estado'] === $estado ? ' selected' : '' ?>><?= h($estado) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group"><label for="presupuesto-<?= (int) $incidencia['id_incidencia'] ?>">Presupuesto (€)</label>
                <input id="presupuesto-<?= (int) $incidencia['id_incidencia'] ?>" name="presupuesto" type="number" min="0" max="99999999.99" step="0.01" value="<?= h((string) ($incidencia['presupuesto'] ?? '')) ?>" required>
              </div>
              <div class="form-group"><label for="espera-<?= (int) $incidencia['id_incidencia'] ?>">Plazo estimado (días)</label>
                <input id="espera-<?= (int) $incidencia['id_incidencia'] ?>" name="tiempo_espera_dias" type="number" min="0" max="36500" step="1" value="<?= h((string) ($incidencia['tiempo_espera_dias'] ?? '')) ?>" required>
              </div>
            </div>
            <div class="form-group"><label for="descripcion-<?= (int) $incidencia['id_incidencia'] ?>">Plan de reparación (obligatorio)</label>
              <textarea id="descripcion-<?= (int) $incidencia['id_incidencia'] ?>" name="descripcion_empresa" rows="3" maxlength="5000" required><?= h((string) ($incidencia['descripcion_empresa'] ?? '')) ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Guardar respuesta</button>
          </form>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<section class="panel">
  <h2>Incidencias disponibles</h2>
  <form method="get" class="card">
    <label for="buscar">Buscar por título o ciudad</label>
    <input id="buscar" name="buscar" value="<?= h((string) ($_GET['buscar'] ?? '')) ?>">
    <button class="btn btn-secondary">Buscar</button>
  </form>
  <?php if (!$disponibles): ?><p>No hay incidencias disponibles.</p><?php endif; ?>
  <?php foreach ($disponibles as $aviso): ?>
    <form class="card" method="post" action="../php/procesar_formulario.php">
      <?= csrfField() ?>
      <input type="hidden" name="accion" value="coger_incidencia">
      <input type="hidden" name="id_incidencia" value="<?= (int) $aviso['id_incidencia'] ?>">
      <p><strong><?= h($aviso['titulo']) ?></strong> · <?= h((string) $aviso['ciudad']) ?> · <?= h((string) $aviso['prioridad']) ?></p>
      <button class="btn btn-secondary">Coger incidencia</button>
    </form>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

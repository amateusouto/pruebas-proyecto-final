<?php
require_once __DIR__ . '/_bootstrap.php';
extract($controladores['incidencias']->prepararFicha($_GET), EXTR_SKIP);
$titulo = 'Detalle de incidencia';
$active = 'incidencias';
$id = (int) $incidencia['id'];
$gestor = $usuario['rol'] === 'Administrador de finca';
$abierta = !in_array($incidencia['estado'], ['Cancelada', 'Finalizada'], true);
$puedeEditar = $abierta && $gestor;
require __DIR__ . '/_header.php';
?>
<section class="panel incidencia-ficha">
  <header class="ficha-cabecera">
    <a href="panel-incidencias.php">← Volver a incidencias</a>
    <h1><?= h($incidencia['titulo']) ?></h1>
    <p class="ficha-metadatos">#<?= $id ?> · <?= h($incidencia['comunidad']) ?> · <?= h($incidencia['espacio']) ?> · <?= h($incidencia['fecha']) ?></p>
  </header>

  <div class="ficha-grid">
    <article class="card">
      <h2>Aviso</h2>
      <p><span class="badge"><?= h($incidencia['estado']) ?></span> · Prioridad <?= h((string) $incidencia['prioridad']) ?></p>
      <p><?= $incidencia['prioridad_validada'] === null ? 'Prioridad pendiente de validar' : 'Prioridad validada' ?></p>
      <p><?= nl2br(h($incidencia['descripcion'])) ?></p>
      <?php if ($incidencia['motivo_cancelacion']): ?><p>Motivo de cancelación: <?= h($incidencia['motivo_cancelacion']) ?></p><?php endif; ?>
    </article>
    <article class="card">
      <h2>Reparación</h2>
      <p><strong>Empresa:</strong> <?= h($incidencia['empresa'] ?? 'Sin asignar') ?></p>
      <?php if ($incidencia['descripcion_empresa']): ?><p><?= nl2br(h($incidencia['descripcion_empresa'])) ?></p><?php endif; ?>
      <?php if ($incidencia['presupuesto'] !== null): ?>
        <p>Presupuesto: <?= h(number_format((float) $incidencia['presupuesto'], 2, ',', '.')) ?> €</p>
      <?php endif; ?>
      <?php if ($incidencia['tiempo_espera_dias'] !== null): ?><p>Plazo: <?= (int) $incidencia['tiempo_espera_dias'] ?> días</p><?php endif; ?>
    </article>
  </div>

  <?php if ($gestor || $puedeEditar): ?>
  <h2>Gestionar incidencia</h2>
  <div class="ficha-grid">
    <?php if ($gestor): ?>
    <form class="card ficha-formulario" method="post" action="../php/procesar_formulario.php">
      <?= csrfField() ?>
      <input type="hidden" name="accion" value="validar_prioridad">
      <input type="hidden" name="id_incidencia" value="<?= $id ?>">
      <label for="prioridad"><strong>Prioridad confirmada</strong></label>
      <select id="prioridad" name="prioridad">
        <?php foreach ($prioridades as $valor): ?>
          <option value="<?= h($valor) ?>" <?= $valor === $incidencia['prioridad'] ? 'selected' : '' ?>><?= h($valor) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-secondary">Validar prioridad</button>
    </form>
    <?php if ($abierta && $empresas): ?>
    <form class="card ficha-formulario" method="post" action="../php/procesar_formulario.php">
      <?= csrfField() ?>
      <input type="hidden" name="accion" value="asignar_empresa">
      <input type="hidden" name="id_incidencia" value="<?= $id ?>">
      <label for="empresa"><strong>Empresa asignada</strong></label>
      <select id="empresa" name="id_empresa">
        <option value="">Sin asignar</option>
        <?php foreach ($empresas as $empresa): ?>
          <option value="<?= (int) $empresa['id_usuario'] ?>" <?= (int) $incidencia['id_empresa'] === (int) $empresa['id_usuario'] ? 'selected' : '' ?>>
            <?= h(trim($empresa['nombre'] . ($empresa['especialidad'] ? ' · ' . $empresa['especialidad'] : ''))) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-secondary">Guardar asignación</button>
    </form>
    <?php endif; ?>
    <?php endif; ?>
    <?php if ($puedeEditar): ?>
    <form class="card ficha-formulario" method="post" action="../php/procesar_formulario.php">
      <?= csrfField() ?>
      <input type="hidden" name="accion" value="editar_incidencia">
      <input type="hidden" name="id_incidencia" value="<?= $id ?>">
      <h3>Editar aviso</h3>
      <label for="titulo">Título</label>
      <input id="titulo" name="titulo" value="<?= h($incidencia['titulo']) ?>" minlength="5" maxlength="150" required>
      <label for="descripcion">Descripción</label>
      <textarea id="descripcion" name="descripcion" rows="4" required><?= h($incidencia['descripcion']) ?></textarea>
      <label for="zona">Zona</label>
      <select id="zona" name="id_espacio" required>
        <option value="">Selecciona una zona</option>
        <?php foreach ($zonasEdicion as $zona): ?>
          <option value="<?= (int) $zona['id_espacio'] ?>" <?= (int) $zona['id_espacio'] === (int) $incidencia['id_espacio'] ? 'selected' : '' ?>><?= h($zona['nombre']) ?></option>
        <?php endforeach; ?>
      </select>
      <label for="prioridad_propuesta">Prioridad propuesta</label>
      <select id="prioridad_propuesta" name="prioridad">
        <?php foreach ($prioridades as $valor): ?>
          <option value="<?= h($valor) ?>" <?= $valor === $incidencia['prioridad_propuesta'] ? 'selected' : '' ?>><?= h($valor) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-primary">Guardar aviso</button>
    </form>
    <form class="card ficha-formulario" method="post" action="../php/procesar_formulario.php">
      <?= csrfField() ?>
      <input type="hidden" name="accion" value="cancelar_incidencia">
      <input type="hidden" name="id_incidencia" value="<?= $id ?>">
      <h3>Cancelar aviso</h3>
      <label for="motivo">Motivo de cancelación</label>
      <textarea id="motivo" name="motivo" rows="2" maxlength="500" required></textarea>
      <button class="btn btn-secondary">Cancelar aviso</button>
    </form>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

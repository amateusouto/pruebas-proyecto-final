<?php
require_once __DIR__ . '/_bootstrap.php';
$datos = $controladores['incidencias']->panel($_GET);
extract($datos, EXTR_SKIP);

$titulo = 'Panel de incidencias — Gestión Integral de Espacios';
$subtitulo = 'Incidencias y espacios comunes';
$active = 'incidencias';
require __DIR__ . '/_header.php';
?>
<?php if ($usuario['rol'] === 'Administrador de finca'): ?>
  <div class="alert alert--warning" role="note">Cuenta de demostración: la cuota de 10 €/mes está pendiente y no se ha realizado ningún cobro.</div>
<?php endif; ?>
<section class="panel">
  <div class="toolbar">
    <div><h1>Panel de incidencias</h1><p>Consulta las incidencias de tu comunidad.</p></div>
    <?php if ($usuario['rol'] !== 'Administrador'): ?>
      <a class="btn btn-primary" href="nueva-incidencia.php">+ Nueva incidencia</a>
    <?php endif; ?>
  </div>
  <form class="card form-grid filters-grid" method="get">
    <div class="form-group">
      <label for="estado">Filtrar por estado</label>
      <select id="estado" name="estado">
        <option value="todas">Todos los estados</option>
        <?php foreach ($estados as $valor): ?>
          <option value="<?= h($valor) ?>"<?= $estado === $valor ? ' selected' : '' ?>><?= h($valor) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label for="prioridad">Filtrar por prioridad</label>
      <select id="prioridad" name="prioridad">
        <option value="todas">Todas las prioridades</option>
        <?php foreach ($prioridades as $valor): ?>
          <option value="<?= h($valor) ?>"<?= $prioridad === $valor ? ' selected' : '' ?>><?= h($valor) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group"><button class="btn btn-secondary" type="submit">Aplicar filtros</button></div>
  </form>
  <?php $mostrarEmpresa = $usuario['rol'] !== 'Vecino'; ?>
  <div class="table-wrap table-wrap--spaced">
    <table>
      <thead><tr>
        <th>ID</th><th>Título</th><th>Zona / Espacio</th><th>Prioridad</th><th>Estado</th>
        <th>Fecha</th><th>Respuesta de empresa</th>
        <?php if ($mostrarEmpresa): ?><th>Empresa asignada</th><?php endif; ?>
      </tr></thead>
      <tbody>
        <?php if (!$incidencias): ?>
          <tr><td colspan="<?= $mostrarEmpresa ? 8 : 7 ?>">No hay incidencias que coincidan con los filtros.</td></tr>
        <?php endif; ?>
        <?php foreach ($incidencias as $incidencia): ?>
          <tr>
            <td>#<?= (int) $incidencia['id'] ?></td>
            <td><strong>
              <?php if ($usuario['rol'] === 'Administrador de finca'): ?>
                <a href="ficha-incidencia.php?id=<?= (int) $incidencia['id'] ?>"><?= h($incidencia['titulo']) ?></a>
              <?php else: ?><?= h($incidencia['titulo']) ?><?php endif; ?>
            </strong></td>
            <td><?= h($incidencia['espacio']) ?><?php if ($usuario['rol'] === 'Administrador'): ?><br><small><?= h($incidencia['comunidad']) ?></small><?php endif; ?></td>
            <td><?= h((string) $incidencia['prioridad']) ?><br><small><?= $incidencia['prioridad_validada'] === null ? 'Por validar' : 'Validada' ?></small></td>
            <td><span class="badge"><?= h($incidencia['estado']) ?></span></td>
            <td><?= h($incidencia['fecha']) ?></td>
            <td>
              <?php if ($incidencia['estado'] === 'Rechazada'): ?>
                Encargo rechazado
              <?php elseif ($incidencia['presupuesto'] !== null): ?>
                <?= h(number_format((float) $incidencia['presupuesto'], 2, ',', '.')) ?> €
                <?php if ($incidencia['tiempo_espera_dias'] !== null): ?>
                  · <?= (int) $incidencia['tiempo_espera_dias'] ?> días
                <?php endif; ?>
              <?php elseif ($incidencia['descripcion_empresa']): ?>
                Respuesta disponible
              <?php else: ?>
                Sin respuesta todavía
              <?php endif; ?>
            </td>
            <?php if ($mostrarEmpresa): ?><td><?= h($incidencia['empresa'] ?? 'Sin asignar') ?></td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
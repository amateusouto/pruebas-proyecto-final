<?php
require_once __DIR__ . '/_bootstrap.php';
$datos = $controladores['admin']->prepararZonas();
extract($datos, EXTR_SKIP);
$titulo = 'Gestionar zonas — Gestión Integral de Espacios';
$subtitulo = 'Administración de zonas comunes';
$active = 'zonas';
require __DIR__ . '/_header.php';
?>
<section class="panel">
  <h1>Zonas y espacios comunes</h1>
  <p>Añade espacios comunes y asócialos a su finca correspondiente.</p>
  <form action="../php/procesar_formulario.php" method="post" class="card">
    <?= csrfField() ?>
    <input type="hidden" name="accion" value="crear_zona">
    <h2>Añadir nueva zona</h2>
    <div class="form-grid">
      <div class="form-group"><label for="nombre">Nombre</label><input id="nombre" name="nombre" maxlength="100" required></div>
      <div class="form-group"><label for="tipo">Tipo (opcional)</label><input id="tipo" name="tipo" maxlength="100"></div>
      <div class="form-group"><label for="id_comunidad">Finca</label>
        <select id="id_comunidad" name="id_comunidad" required>
          <option value="">-- Selecciona una finca --</option>
          <?php foreach ($fincas as $finca): ?>
            <option value="<?= (int) $finca['id_comunidad'] ?>"><?= h((string) $finca['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-primary btn-guardar-alta">Guardar zona</button>
  </form>
  <div class="table-wrap table-wrap--spaced"><table>
    <thead><tr><th>ID</th><th>Nombre</th><th>Tipo</th><th>Finca</th></tr></thead>
    <tbody>
      <?php if (!$zonas): ?><tr><td colspan="4">No hay zonas registradas.</td></tr>
      <?php else: foreach ($zonas as $zona): ?>
        <tr><td><?= (int) $zona['id_espacio'] ?></td><td><?= h((string) $zona['nombre']) ?></td>
          <td><?= h((string) ($zona['tipo'] ?? 'Zona común')) ?></td><td><?= h((string) $zona['finca']) ?></td></tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

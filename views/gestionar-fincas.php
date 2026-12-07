<?php
require_once __DIR__ . '/_bootstrap.php';
$datos = $controladores['admin']->prepararFincas($_GET);
extract($datos, EXTR_SKIP);
$esAdministradorFinca = $usuario['rol'] === 'Administrador de finca';
$titulo = 'Gestionar fincas — Gestión Integral de Espacios';
$subtitulo = 'Administración de comunidades';
$active = 'fincas';
require __DIR__ . '/_header.php';
?>
<section class="panel">
  <h1>Gestión de fincas</h1>
  <p>Registra nuevas fincas y consulta las comunidades que puedes administrar.</p>
  <?php if ($fincaEditar !== null): ?>
    <form action="../php/procesar_formulario.php" method="post" class="card">
      <?= csrfField() ?>
      <input type="hidden" name="accion" value="editar_finca">
      <input type="hidden" name="id_comunidad" value="<?= (int) $fincaEditar['id_comunidad'] ?>">
      <h2>Editar finca</h2>
      <div class="form-grid">
        <div class="form-group">
          <label for="nombre_editar">Nombre</label>
          <input id="nombre_editar" name="nombre" maxlength="150" required value="<?= h((string) $fincaEditar['nombre']) ?>">
        </div>
        <div class="form-group">
          <label for="direccion_editar">Dirección</label>
          <input id="direccion_editar" name="direccion" maxlength="255" required value="<?= h((string) $fincaEditar['direccion']) ?>">
        </div>
        <div class="form-group">
          <label for="ciudad_editar">Ciudad</label>
          <input id="ciudad_editar" name="ciudad" maxlength="100" value="<?= h((string) ($fincaEditar['ciudad'] ?? '')) ?>">
        </div>
        <div class="form-group">
          <label for="codigo_postal_editar">Código postal</label>
          <input id="codigo_postal_editar" name="codigo_postal" maxlength="10" value="<?= h((string) ($fincaEditar['codigo_postal'] ?? '')) ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Guardar cambios</button>
      <a class="btn btn-secondary" href="gestionar-fincas.php">Cancelar</a>
    </form>
  <?php endif; ?>
  <form action="../php/procesar_formulario.php" method="post" class="card">
    <?= csrfField() ?>
    <input type="hidden" name="accion" value="crear_finca">
    <h2>Crear nueva finca</h2>
    <div class="form-grid">
      <div class="form-group"><label for="nombre">Nombre</label><input id="nombre" name="nombre" maxlength="150" required></div>
      <div class="form-group"><label for="direccion">Dirección</label><input id="direccion" name="direccion" maxlength="255" required></div>
      <div class="form-group"><label for="ciudad">Ciudad</label><input id="ciudad" name="ciudad" maxlength="100"></div>
      <div class="form-group"><label for="codigo_postal">Código postal</label><input id="codigo_postal" name="codigo_postal" maxlength="10"></div>
    </div>
    <button type="submit" class="btn btn-primary btn-guardar-alta">Guardar finca</button>
  </form>
  <p>Al eliminar una finca se borran sus zonas y se desvinculan sus usuarios. No se puede eliminar si tiene incidencias registradas.</p>
  <div class="table-wrap table-wrap--spaced"><table>
    <thead><tr><th>Nombre</th><th>Dirección</th><th>Ciudad</th><th>C.P.</th><th>Usuarios</th><?php if ($esAdministradorFinca): ?><th>Finca activa</th><?php endif; ?><th>Acciones</th></tr></thead>
    <tbody>
      <?php if (!$fincas): ?><tr><td colspan="<?= $esAdministradorFinca ? 7 : 6 ?>">No hay fincas registradas.</td></tr>
      <?php else: foreach ($fincas as $finca): ?>
        <tr><td><?= h((string) $finca['nombre']) ?></td><td><?= h((string) $finca['direccion']) ?></td>
          <td><?= h((string) ($finca['ciudad'] ?? '—')) ?></td><td><?= h((string) ($finca['codigo_postal'] ?? '—')) ?></td>
          <td><?= (int) $finca['vecinos'] ?></td>
          <?php if ($esAdministradorFinca): ?>
            <td>
              <?php if ($finca['activa']): ?>
                <span class="badge">Activa</span>
              <?php else: ?>
                <form action="../php/procesar_formulario.php" method="post">
                  <?= csrfField() ?>
                  <input type="hidden" name="accion" value="seleccionar_finca">
                  <input type="hidden" name="id_comunidad" value="<?= (int) $finca['id_comunidad'] ?>">
                  <button class="btn btn-secondary" type="submit">Usar esta finca</button>
                </form>
              <?php endif; ?>
            </td>
          <?php endif; ?>
          <td>
            <a class="btn btn-secondary" href="gestionar-fincas.php?editar=<?= (int) $finca['id_comunidad'] ?>">Editar</a>
            <form action="../php/procesar_formulario.php" method="post" onsubmit="return confirm('¿Eliminar esta finca? Se borrarán sus zonas y se desvincularán sus usuarios. No se puede deshacer.');">
              <?= csrfField() ?>
              <input type="hidden" name="accion" value="eliminar_finca">
              <input type="hidden" name="id_comunidad" value="<?= (int) $finca['id_comunidad'] ?>">
              <button class="btn btn-secondary" type="submit">Eliminar</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

<?php
require_once __DIR__ . '/_bootstrap.php';
$datos = $controladores['admin']->prepararEmpresas();
extract($datos, EXTR_SKIP);
$titulo = 'Gestionar empresas — Gestión Integral de Espacios';
$subtitulo = 'Administración de empresas de reparaciones';
$active = 'empresas';
require __DIR__ . '/_header.php';
?>
<section class="panel">
  <h1>Empresas de reparaciones</h1>
  <p>Revisa las solicitudes de alta y activa las empresas que puedan trabajar en la plataforma.</p>
  <div class="table-wrap table-wrap--spaced"><table>
    <thead><tr><th>Empresa</th><th>Correo de acceso</th><th>Estado y acciones</th></tr></thead>
    <tbody>
      <?php if (!$empresas): ?><tr><td colspan="3">No hay empresas creadas todavía.</td></tr>
      <?php else: foreach ($empresas as $empresa): ?>
        <tr><td><strong><?= h((string) $empresa['nombre']) ?></strong></td><td><?= h((string) $empresa['email']) ?></td><td>
    <p>
      <?php if ($empresa['estado_cuenta'] === 'pendiente'): ?>
        <strong>Cuenta pendiente de activar.</strong> Pulsa «Activar cuenta» para incorporarla.
      <?php elseif ($empresa['estado_cuenta'] === 'activa'): ?>
        Cuenta activa.
      <?php else: ?>
        Cuenta desactivada.
      <?php endif; ?>
    </p>
    <form method="post" action="../php/procesar_formulario.php">
      <?= csrfField() ?>
      <input type="hidden" name="accion" value="editar_empresa">
      <input type="hidden" name="id_usuario" value="<?= (int) $empresa['id_usuario'] ?>">
      <input name="nombre" aria-label="Nombre" value="<?= h($empresa['nombre']) ?>" maxlength="100" required>
      <input name="email" aria-label="Correo" type="email" value="<?= h($empresa['email']) ?>" maxlength="150" required>
      <input name="especialidad" aria-label="Especialidad" placeholder="Especialidad" value="<?= h((string) $empresa['especialidad']) ?>" maxlength="150">
      <button name="estado" value="activa" class="btn btn-secondary"><?= $empresa['estado_cuenta'] === 'activa' ? 'Guardar cambios' : 'Activar cuenta' ?></button>
      <?php if ($empresa['estado_cuenta'] !== 'desactivada'): ?>
        <button name="estado" value="desactivada" class="btn btn-secondary">Dar de baja</button>
      <?php endif; ?>
    </form>
    </td></tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

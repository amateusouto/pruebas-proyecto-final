<?php
require_once __DIR__ . '/_bootstrap.php';
$datos = $controladores['admin']->prepararAdministradores();
extract($datos, EXTR_SKIP);
$titulo = 'Administradores de finca — Gestión Integral de Espacios';
$subtitulo = 'Administración de cuentas por finca';
$active = 'administradores';
require __DIR__ . '/_header.php';
?>
<section class="panel">
  <h1>Administradores de finca</h1>
  <p>Crea cuentas locales sin asignarles una finca. Al iniciar sesión por primera vez, cada administrador registrará la suya.</p>
  <form action="../php/procesar_formulario.php" method="post" class="card">
    <?= csrfField() ?>
    <input type="hidden" name="accion" value="crear_administrador_finca">
    <h2>Crear cuenta</h2>
    <div class="form-grid">
      <div class="form-group"><label for="nombre">Nombre</label><input id="nombre" name="nombre" maxlength="100" required></div>
      <div class="form-group"><label for="apellidos">Apellidos</label><input id="apellidos" name="apellidos" maxlength="150" required></div>
      <div class="form-group"><label for="email">Correo de acceso</label><input id="email" name="email" type="email" maxlength="150" required></div>
      <div class="form-group"><label for="password">Contraseña inicial (mínimo 8 caracteres)</label><input id="password" name="password" type="password" minlength="8" required></div>
    </div>
    <p>Entrega la contraseña inicial directamente a la persona. No se volverá a mostrar.</p>
    <button type="submit" class="btn btn-primary">Crear administrador de finca</button>
  </form>
  <div class="table-wrap table-wrap--spaced"><table>
    <thead><tr><th>Administrador</th><th>Correo</th><th>Finca / estado</th></tr></thead>
    <tbody>
      <?php if (!$administradores): ?><tr><td colspan="3">No hay administradores de finca todavía.</td></tr>
      <?php else: foreach ($administradores as $admin): ?>
        <tr><td><?= h(trim((string) $admin['nombre'] . ' ' . (string) $admin['apellidos'])) ?></td>
          <td><?= h((string) $admin['email']) ?></td>
          <td><?= h((string) ($admin['finca'] ?? 'Pendiente de alta')) ?></td></tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

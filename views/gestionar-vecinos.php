<?php
require_once __DIR__ . '/_bootstrap.php';
extract($controladores['admin']->prepararVecinos(), EXTR_SKIP);
$titulo = 'Solicitudes de vecinos';
require __DIR__ . '/_header.php';
?>
<section class="panel">
  <h1>Solicitudes de vecinos</h1>
  <?php if (!$vecinos): ?><p>No hay solicitudes pendientes en la finca activa.</p><?php endif; ?>
  <?php foreach ($vecinos as $vecino): ?>
    <form method="post" class="card" action="../php/procesar_formulario.php">
      <?= csrfField() ?>
      <input type="hidden" name="accion" value="aprobar_vecino">
      <input type="hidden" name="id_usuario" value="<?= (int) $vecino['id_usuario'] ?>">
      <p><?= h(trim($vecino['nombre'] . ' ' . $vecino['apellidos'])) ?> · <?= h($vecino['email']) ?></p>
      <button name="aprobar" value="1" class="btn btn-primary">Aprobar</button>
      <button name="aprobar" value="0" class="btn btn-secondary">Rechazar</button>
    </form>
  <?php endforeach; ?>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
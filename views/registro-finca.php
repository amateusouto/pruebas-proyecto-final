<?php
require_once __DIR__ . '/_bootstrap.php';
$titulo = 'Registro de finca — Gestión Integral de Espacios';
$subtitulo = 'Alta de finca y facturación';
require __DIR__ . '/_header.php';
?>
<section class="panel">
  <h1>Registrar una finca</h1>
  <p class="alert alert--warning" role="note">Cuota mensual demostrativa: 10 €. No se realizan cobros ni se solicitan datos de tarjeta.</p>
  <form action="../php/procesar_formulario.php" method="post">
    <?= csrfField() ?>
    <input type="hidden" name="accion" value="registrar_finca">
    <h2>Datos de la finca</h2>
    <div class="form-grid">
      <div class="form-group"><label for="nombre_finca">Nombre de la finca</label><input id="nombre_finca" name="nombre_finca" maxlength="150" required></div>
      <div class="form-group"><label for="direccion_finca">Dirección</label><input id="direccion_finca" name="direccion_finca" maxlength="255" required></div>
      <div class="form-group"><label for="ciudad_finca">Ciudad</label><input id="ciudad_finca" name="ciudad_finca" maxlength="100" required></div>
      <div class="form-group"><label for="codigo_postal_finca">Código postal</label><input id="codigo_postal_finca" name="codigo_postal_finca" maxlength="10" required></div>
    </div>
    <h2>Datos de facturación</h2>
    <div class="form-grid">
      <div class="form-group"><label for="razon_social">Razón social</label><input id="razon_social" name="razon_social" maxlength="150" required></div>
      <div class="form-group"><label for="nif">NIF/CIF</label><input id="nif" name="nif" maxlength="20" required></div>
      <div class="form-group"><label for="direccion_fiscal">Dirección fiscal</label><input id="direccion_fiscal" name="direccion_fiscal" maxlength="255" required></div>
      <div class="form-group"><label for="codigo_postal_fiscal">Código postal fiscal</label><input id="codigo_postal_fiscal" name="codigo_postal_fiscal" maxlength="20" required></div>
      <div class="form-group"><label for="ciudad_fiscal">Ciudad fiscal</label><input id="ciudad_fiscal" name="ciudad_fiscal" maxlength="100" required></div>
      <div class="form-group"><label for="email_facturacion">Correo de facturación</label><input type="email" id="email_facturacion" name="email_facturacion" maxlength="254" required></div>
      <div class="form-group"><label for="persona_contacto">Persona de contacto</label><input id="persona_contacto" name="persona_contacto" maxlength="150" required></div>
    </div>
    <h2>Cuenta de acceso</h2>
    <div class="form-grid">
      <div class="form-group"><label for="email">Correo para iniciar sesión</label><input type="email" id="email" name="email" maxlength="150" required></div>
      <div class="form-group"><label for="password">Contraseña (mínimo 8 caracteres)</label><input type="password" id="password" name="password" minlength="8" required></div>
      <div class="form-group"><label for="confirmar_password">Repetir contraseña</label><input type="password" id="confirmar_password" name="confirmar_password" minlength="8" required></div>
    </div>
    <button type="submit" class="btn btn-primary">Registrar finca</button>
  </form>
  <p class="form-footer form-footer--left"><a href="crear-cuenta.php">Volver a elegir tipo de cuenta</a></p>
</section>
<?php require __DIR__ . '/_footer.php'; ?>

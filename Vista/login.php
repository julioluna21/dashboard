<?php
session_start();
if (!isset($_SESSION['IdUsuarios'])) {
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Iniciar sesión · Regency</title>
  <link rel="icon" href="../public/img/consicon.ico" type="image/ico">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="../public/css/login.css?v=3">
</head>
<body>

<main class="lg-escena">
  <section class="lg-tarjeta" aria-live="polite">
    <img class="lg-logo" src="../public/img/logoblanco.png" alt="Regency">

    <!-- Panel: iniciar sesión -->
    <div class="lg-panel" id="panel-login">
      <h1 class="lg-titulo">Bienvenido</h1>
      <p class="lg-sub">Ingresa con tu usuario para continuar</p>

      <form name="frmAcceso" id="frmAcceso" novalidate>
        <label class="lg-label" for="LoginUsuarios">Usuario</label>
        <div class="lg-campo">
          <i class="ti ti-user" aria-hidden="true"></i>
          <input type="text" name="LoginUsuarios" id="LoginUsuarios" placeholder="Tu nombre de usuario" autocomplete="username" required>
        </div>

        <label class="lg-label" for="ClaveUsuarios">Contraseña</label>
        <div class="lg-campo">
          <i class="ti ti-lock" aria-hidden="true"></i>
          <input type="password" name="ClaveUsuarios" id="ClaveUsuarios" placeholder="Tu contraseña" autocomplete="current-password" required>
          <button type="button" class="lg-ojo" id="btn-ver-clave" aria-label="Mostrar contraseña" title="Mostrar contraseña">
            <i class="ti ti-eye"></i>
          </button>
        </div>
        <p class="lg-aviso-mayus" id="aviso-mayus" hidden><i class="ti ti-arrow-big-up-line"></i> Bloq Mayús está activado</p>

        <div class="lg-mensaje" id="msg-login" role="alert" hidden></div>

        <button type="submit" class="lg-btn" id="btn-ingresar">
          <span class="lg-btn-texto">Iniciar sesión</span>
          <i class="ti ti-arrow-right" aria-hidden="true"></i>
        </button>
      </form>

      <button type="button" class="lg-enlace" id="ir-recuperar">¿Olvidaste tu contraseña?</button>
    </div>

    <!-- Panel: recuperar contraseña -->
    <div class="lg-panel" id="panel-recuperar" hidden>
      <h1 class="lg-titulo">Recuperar contraseña</h1>
      <p class="lg-sub">Escribe tu usuario y te enviaremos una nueva contraseña al correo registrado</p>

      <form id="frmrecuperar" method="POST" novalidate>
        <input type="hidden" name="idcolaborador" id="iduser">
        <label class="lg-label" for="LoginUsuariosr">Usuario</label>
        <div class="lg-campo">
          <i class="ti ti-user" aria-hidden="true"></i>
          <input type="text" name="LoginUsuarios" id="LoginUsuariosr" placeholder="Tu nombre de usuario" autocomplete="username" required>
        </div>

        <div class="lg-mensaje" id="msg-recuperar" role="alert" hidden></div>

        <button type="submit" class="lg-btn" id="btrecuperar">
          <span class="lg-btn-texto">Recuperar</span>
          <i class="ti ti-mail-forward" aria-hidden="true"></i>
        </button>
      </form>

      <button type="button" class="lg-enlace" id="ir-login"><i class="ti ti-arrow-left"></i> Volver a iniciar sesión</button>
    </div>
  </section>

  <p class="lg-pie">© <?php echo date('Y'); ?> Regency Services</p>
</main>

<script src="../vendors/jquery/dist/jquery.min.js"></script>
<script src="../Ajax/loginAjax.js?v=2"></script>
</body>
</html>
<?php
} else {
  echo "<script>window.history.go(-1)</script>";
}
?>

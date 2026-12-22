<?php
session_start();
if(isset($_SESSION['IdUsuarios'])){
$modulosAcceso=explode(",",$_SESSION['perfil']);
include('header.php');
?>

<div id="page-content-wrapper">

  <section class="ini-banner">
    <div>
      <span class="ini-saludo" id="ini-saludo">Bienvenido</span>
      <h1>¡Bienvenido, <?php echo htmlspecialchars($_SESSION['nombrecolab'] ?? ''); ?>!</h1>
      <p>Sistema Dashboard Regency · Selecciona un módulo para comenzar.</p>
    </div>
    <div class="ini-reloj">
      <strong id="ini-hora">--:--:--</strong>
      <span id="ini-fecha"></span>
    </div>
  </section>

  <div class="ini-seccion">
    <h2>Accesos rápidos</h2>
    <span>Módulos habilitados para tu usuario</span>
  </div>
  <div class="ini-accesos" id="ini-accesos"></div>

</div>

<style>
  .ini-banner {
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 20px;
    padding: 26px 30px; margin-bottom: 28px; border-radius: 16px; color: #fff;
    background: linear-gradient(120deg, #5a1512 0%, #871F1B 55%, #a8362f 100%);
    box-shadow: var(--sombra-2); position: relative; overflow: hidden;
  }
  .ini-banner::after {
    content: ""; position: absolute; right: -60px; top: -80px; width: 260px; height: 260px; border-radius: 50%;
    background: radial-gradient(circle, rgba(255,255,255,.14), rgba(255,255,255,0) 70%); pointer-events: none;
  }
  .ini-saludo { font-size: .6875rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; opacity: .8; }
  .ini-banner h1 { color: #fff; font-size: 1.5rem; margin: 4px 0 4px; }
  .ini-banner p { margin: 0; font-size: .8125rem; opacity: .85; }
  .ini-reloj { text-align: right; position: relative; z-index: 1; }
  .ini-reloj strong { display: block; font-size: 1.75rem; font-variant-numeric: tabular-nums; letter-spacing: .02em; }
  .ini-reloj span { font-size: .75rem; opacity: .85; text-transform: capitalize; }
  .ini-seccion { display: flex; align-items: baseline; gap: 12px; margin-bottom: 14px; }
  .ini-seccion h2 { font-size: 1rem; margin: 0; }
  .ini-seccion span { color: var(--text-3); font-size: .8125rem; }
  .ini-accesos { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 14px; }
  .ini-acceso {
    display: flex; align-items: center; gap: 14px; padding: 16px; border-radius: 14px;
    background: var(--surface); border: 1px solid var(--border); color: var(--text) !important;
    text-decoration: none !important; box-shadow: var(--sombra-1);
    transition: border-color .15s, box-shadow .15s, transform .15s;
  }
  .ini-acceso:hover { border-color: var(--primary-text); box-shadow: var(--sombra-2); transform: translateY(-2px); }
  .ini-acceso .ti {
    width: 42px; height: 42px; flex: none; display: grid; place-items: center; border-radius: 12px;
    font-size: 21px; background: var(--primary-soft); color: var(--primary-text);
  }
  .ini-acceso strong { display: block; font-size: .8125rem; }
  .ini-acceso small { color: var(--text-3); font-size: .75rem; }
  @media (max-width: 640px) { .ini-reloj { text-align: left; } }
  @media (prefers-reduced-motion: reduce) { .ini-acceso:hover { transform: none; } }
</style>

<?php include('footer.php'); ?>

<script>
(function () {
  // Saludo y reloj
  function actualizar() {
    var d = new Date(), h = d.getHours();
    document.getElementById('ini-saludo').textContent = h < 12 ? 'Buenos días' : (h < 19 ? 'Buenas tardes' : 'Buenas noches');
    document.getElementById('ini-hora').textContent = d.toLocaleTimeString('es-CO', { hour12: false });
    document.getElementById('ini-fecha').textContent = d.toLocaleDateString('es-CO', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  }
  actualizar(); setInterval(actualizar, 1000);

  // Accesos rápidos: los mismos módulos del menú (ya filtrados por permisos)
  var cont = document.getElementById('ini-accesos');
  document.querySelectorAll('#sidebar-wrapper .sb-link').forEach(function (a) {
    if (a.getAttribute('href') === 'inicio.php') return;
    var g = a.closest('.sb-group');
    var el = document.createElement('a');
    el.className = 'ini-acceso';
    el.href = a.getAttribute('href');
    el.innerHTML = '<i></i><div><strong></strong><small></small></div>';
    el.querySelector('i').className = a.querySelector('.ti').className;
    el.querySelector('strong').textContent = a.textContent.trim();
    el.querySelector('small').textContent = g ? g.querySelector('.sb-group-toggle span').textContent.trim() : 'General';
    cont.appendChild(el);
  });
})();
</script>

<?php
}else{
  echo "<script>window.location.replace('login.php');</script>";
}
?>

<?php
// Layout común: barra superior, menú lateral y modal de contraseña.
// Cada vista abre <div id="page-content-wrapper"> después de incluir este archivo y footer.php cierra #wrapper.
// Requiere $modulosAcceso (definido por la vista) para mostrar solo los módulos permitidos.
if (!function_exists('permiso')) {
    function permiso(...$codigos) {
        global $modulosAcceso;
        foreach ($codigos as $c) { if (in_array($c, $modulosAcceso)) return true; }
        return false;
    }
}
$nombreUsuario = isset($_SESSION['nombrecolab']) ? $_SESSION['nombrecolab'] : '';
$partesNombre = preg_split('/\s+/', trim($nombreUsuario));
$iniciales = mb_strtoupper(mb_substr($partesNombre[0] ?? '', 0, 1) . mb_substr($partesNombre[1] ?? '', 0, 1));
?>
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Regency · Dashboard</title>
  <link rel="icon" href="../public/img/consicon.ico" type="image/ico">

  <!-- Tema y estado del menú antes de pintar, para evitar parpadeos -->
  <script>
    (function () {
      try {
        var t = localStorage.getItem('tema') === 'dark' ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', t);
        if (localStorage.getItem('menuColapsado') === '1') document.documentElement.classList.add('sb-collapsed');
      } catch (e) {}
    })();
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@3.19.0/dist/tabler-icons.min.css" rel="stylesheet">

  <link href="//maxcdn.bootstrapcdn.com/bootstrap/4.1.1/css/bootstrap.min.css" rel="stylesheet" id="bootstrap-css">
  <link href="../vendors/font-awesome/css/font-awesome.min.css" rel="stylesheet">
  <link href="../vendors/alertify/alertify.bootstrap.css" rel="stylesheet">
  <link href="../vendors/alertify/alertify.core.css" rel="stylesheet">
  <link href="../vendors/alertify/alertify.default.css" rel="stylesheet">
  <link href="../vendors/select2/dist/css/select2.min.css" rel="stylesheet">
  <link rel="stylesheet" type="text/css" href="../public/datatables/jquery.dataTables.min.css">
  <link href="../public/css/inicionuevo.css" rel="stylesheet">
  <!-- Tema corporativo: debe ir de último para prevalecer -->
  <link href="../public/css/tema.css?v=8" rel="stylesheet">
</head>

<body>

<!-- Modal cambiar contraseña (IDs usados por public/js/inicio.js) -->
<div class="modal fade" id="modal-clave" tabindex="-1" role="dialog" aria-labelledby="modal-clave-label" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modal-clave-label"><i class="ti ti-key"></i> Cambiar contraseña</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
      </div>
      <form id="formclave" method="POST">
        <div class="modal-body">
          <input type="hidden" class="form-control" name="idcolaborador" id="iduser" />
          <div class="form-group">
            <label for="clave">Nueva contraseña</label>
            <input type="password" class="form-control" id="clave" name="clave" required autocomplete="new-password" />
          </div>
          <div class="form-group mb-0">
            <label for="clave2">Confirme la contraseña</label>
            <input type="password" class="form-control" id="clave2" name="clave2" required autocomplete="new-password" />
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-primario" id="btn-agregar-pregunta">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Barra superior -->
<header class="app-topbar">
  <div class="app-topbar-izq">
    <button type="button" class="app-icon-btn" id="btn-menu" aria-label="Mostrar u ocultar menú" aria-controls="sidebar-wrapper">
      <i class="ti ti-menu-2"></i>
    </button>
    <a href="inicio.php" class="app-logo" aria-label="Inicio">
      <img class="logo-claro" src="../public/img/Logo1.png" alt="Regency">
      <img class="logo-oscuro" src="../public/img/logoblanco.png" alt="Regency">
    </a>
  </div>

  <div class="app-busqueda" role="search">
    <i class="ti ti-search"></i>
    <input type="search" id="buscador-menu" placeholder="Buscar módulo…" autocomplete="off" aria-label="Buscar módulo">
    <kbd>Ctrl K</kbd>
    <div class="app-busqueda-resultados" id="resultados-menu" role="listbox"></div>
  </div>

  <div class="app-topbar-der dropdown">
    <button type="button" class="app-usuario" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
      <span class="app-avatar"><?php echo htmlspecialchars($iniciales ?: 'U'); ?></span>
      <span class="app-usuario-nombre"><?php echo htmlspecialchars($nombreUsuario); ?></span>
      <i class="ti ti-chevron-down"></i>
    </button>
    <div class="dropdown-menu dropdown-menu-right app-menu-usuario">
      <div class="app-menu-usuario-cab">
        <strong><?php echo htmlspecialchars($nombreUsuario); ?></strong>
        <span>Sesión activa</span>
      </div>
      <a class="dropdown-item" href="#" data-toggle="modal" data-target="#modal-clave" onclick="clave(<?php echo (int)($_SESSION['Idcolaborador'] ?? 0); ?>)">
        <i class="ti ti-key"></i> Cambiar contraseña
      </a>
      <a class="dropdown-item" href="#" id="btn-tema">
        <i class="ti ti-moon icono-tema"></i> <span class="texto-tema">Modo oscuro</span>
      </a>
      <div class="dropdown-divider"></div>
      <a class="dropdown-item app-salir" href="../Control/ColaboradorControl.php?op=salir">
        <i class="ti ti-logout"></i> Cerrar sesión
      </a>
    </div>
  </div>
</header>

<!-- Menú lateral -->
<aside id="sidebar-wrapper" aria-label="Menú principal">
  <nav>
    <ul class="sb-nav">
      <li><a class="sb-link" href="inicio.php"><i class="ti ti-smart-home"></i><span>Inicio</span></a></li>

      <?php if (permiso("M1")) { ?>
      <li><a class="sb-link" href="DashboardVista.php"><i class="ti ti-chart-pie"></i><span>Dashboard</span></a></li><?php } ?>
      <?php if (permiso("M2")) { ?>
      <li><a class="sb-link" href="DatosVista.php"><i class="ti ti-ticket"></i><span>Ejecución Peajes</span></a></li><?php } ?>
      <?php if (permiso("M12")) { ?>
      <li><a class="sb-link" href="ejecucionAsistencial.php"><i class="ti ti-ambulance"></i><span>Ejecución Asistenciales</span></a></li><?php } ?>
      <?php if (permiso("M24")) { ?>
      <li><a class="sb-link" href="NovedadesVista.php"><i class="ti ti-notes"></i><span>Novedades</span></a></li><?php } ?>
      <?php if (permiso("M39")) { ?>
      <li><a class="sb-link" href="MapaUbicaciones.php"><i class="ti ti-map-pin"></i><span>Mapa Tolis</span></a></li><?php } ?>
      <?php if (permiso("M41")) { ?>
      <li><a class="sb-link" href="MovimientosContablesVista.php"><i class="ti ti-book"></i><span>Movimientos Contables</span></a></li><?php } ?>

      <?php if (permiso("M42", "M43")) { ?>
      <li class="sb-group">
        <button type="button" class="sb-group-toggle" aria-expanded="false"><i class="ti ti-car"></i><span>Flota</span><i class="ti ti-chevron-right sb-caret"></i></button>
        <ul class="sb-sub">
          <?php if (permiso("M42")) { ?><li><a class="sb-link" href="GasolinaRawVista.php"><i class="ti ti-gas-station"></i><span>Combustible</span></a></li><?php } ?>
          <?php if (permiso("M43")) { ?><li><a class="sb-link" href="PeajesRawVista.php"><i class="ti ti-receipt"></i><span>Peajes</span></a></li><?php } ?>
        </ul>
      </li><?php } ?>

      <?php if (permiso("M45", "M46", "M47")) { ?>
      <li class="sb-group">
        <button type="button" class="sb-group-toggle" aria-expanded="false"><i class="ti ti-traffic-cone"></i><span>Señalización</span><i class="ti ti-chevron-right sb-caret"></i></button>
        <ul class="sb-sub">
          <?php if (permiso("M45")) { ?><li><a class="sb-link" href="SenalizacionVista.php"><i class="ti ti-road-sign"></i><span>Señalización</span></a></li><?php } ?>
          <?php if (permiso("M46")) { ?><li><a class="sb-link" href="EvidenciasSenalizacionVista.php"><i class="ti ti-camera"></i><span>Evidencias</span></a></li><?php } ?>
          <?php if (permiso("M47")) { ?><li><a class="sb-link" href="ReporteEvidenciasVista.php"><i class="ti ti-report-search"></i><span>Reporte de evidencias</span></a></li><?php } ?>
        </ul>
      </li><?php } ?>

      <?php if (permiso("M3", "M4", "M5", "M6", "M32")) { ?>
      <li class="sb-group">
        <button type="button" class="sb-group-toggle" aria-expanded="false"><i class="ti ti-settings"></i><span>Configuración</span><i class="ti ti-chevron-right sb-caret"></i></button>
        <ul class="sb-sub">
          <?php if (permiso("M3")) { ?><li><a class="sb-link" href="Colaboradores.php"><i class="ti ti-users"></i><span>Usuarios</span></a></li><?php } ?>
          <?php if (permiso("M4")) { ?><li><a class="sb-link" href="CategoriasVista.php"><i class="ti ti-category"></i><span>Categorías</span></a></li><?php } ?>
          <?php if (permiso("M5")) { ?><li><a class="sb-link" href="CentroOperativoVista.php"><i class="ti ti-building"></i><span>Centro de Operación</span></a></li><?php } ?>
          <?php if (permiso("M6")) { ?><li><a class="sb-link" href="UenVista.php"><i class="ti ti-briefcase"></i><span>Unidad de Negocio</span></a></li><?php } ?>
          <?php if (permiso("M32")) { ?><li><a class="sb-link" href="ProveedorVista.php"><i class="ti ti-truck-delivery"></i><span>Proveedores</span></a></li><?php } ?>
          <?php if (permiso("M32")) { ?><li><a class="sb-link" href="TipoeventoAsistencial.php"><i class="ti ti-list-details"></i><span>Tipo Evento Asistencial</span></a></li><?php } ?>
        </ul>
      </li><?php } ?>

      <?php if (permiso("M7", "M8", "M9", "M10", "M11", "M13")) { ?>
      <li class="sb-group">
        <button type="button" class="sb-group-toggle" aria-expanded="false"><i class="ti ti-file-certificate"></i><span>Configuración Contrato</span><i class="ti ti-chevron-right sb-caret"></i></button>
        <ul class="sb-sub">
          <?php if (permiso("M7")) { ?><li><a class="sb-link" href="ContratoVista.php"><i class="ti ti-file-text"></i><span>Contrato</span></a></li><?php } ?>
          <?php if (permiso("M8")) { ?><li><a class="sb-link" href="ProyectoVista.php"><i class="ti ti-folders"></i><span>Proyectos</span></a></li><?php } ?>
          <?php if (permiso("M9")) { ?><li><a class="sb-link" href="EjecucionContratoVista.php"><i class="ti ti-ticket"></i><span>Contrato Peajes</span></a></li><?php } ?>
          <?php if (permiso("M13")) { ?><li><a class="sb-link" href="EjecucionAsistencialesVista.php"><i class="ti ti-first-aid-kit"></i><span>Contrato Asistenciales</span></a></li><?php } ?>
          <?php if (permiso("M10")) { ?><li><a class="sb-link" href="ClienteVista.php"><i class="ti ti-user-check"></i><span>Cliente</span></a></li><?php } ?>
          <?php if (permiso("M11")) { ?><li><a class="sb-link" href="SocioVista.php"><i class="ti ti-users-group"></i><span>Socios</span></a></li><?php } ?>
        </ul>
      </li><?php } ?>

      <?php if (permiso("M14", "M15", "M16", "M17", "M18", "M27", "M28")) { ?>
      <li class="sb-group">
        <button type="button" class="sb-group-toggle" aria-expanded="false"><i class="ti ti-first-aid-kit"></i><span>Configuración Asistencial</span><i class="ti ti-chevron-right sb-caret"></i></button>
        <ul class="sb-sub">
          <?php if (permiso("M14")) { ?><li><a class="sb-link" href="TipoVehiculoVista.php"><i class="ti ti-car"></i><span>Tipo Vehículo</span></a></li><?php } ?>
          <?php if (permiso("M14S")) { ?><li><a class="sb-link" href="SistemaAfectadoVista.php"><i class="ti ti-tool"></i><span>Sistema Afectado</span></a></li><?php } ?>
          <?php if (permiso("M15")) { ?><li><a class="sb-link" href="VehiculoVista.php"><i class="ti ti-truck"></i><span>Vehículos</span></a></li><?php } ?>
          <?php if (permiso("M16")) { ?><li><a class="sb-link" href="DisponibilidadFolota.php"><i class="ti ti-calendar-stats"></i><span>Disponibilidad Flota</span></a></li><?php } ?>
          <?php if (permiso("M17")) { ?><li><a class="sb-link" href="NovedadesFlota.php"><i class="ti ti-alert-triangle"></i><span>Novedades Flota</span></a></li><?php } ?>
          <?php if (permiso("M18")) { ?><li><a class="sb-link" href="CombustibleVista.php"><i class="ti ti-gas-station"></i><span>Combustible</span></a></li><?php } ?>
          <?php if (permiso("M27")) { ?><li><a class="sb-link" href="ElementoFlota.php"><i class="ti ti-traffic-cone"></i><span>Elementos Viales</span></a></li><?php } ?>
          <?php if (permiso("M28")) { ?><li><a class="sb-link" href="inventarioVista.php"><i class="ti ti-packages"></i><span>Inventario</span></a></li><?php } ?>
        </ul>
      </li><?php } ?>

      <?php if (permiso("M33", "M34", "M35", "M36")) { ?>
      <li class="sb-group">
        <button type="button" class="sb-group-toggle" aria-expanded="false"><i class="ti ti-coin"></i><span>Presupuesto Flota</span><i class="ti ti-chevron-right sb-caret"></i></button>
        <ul class="sb-sub">
          <?php if (permiso("M33")) { ?><li><a class="sb-link" href="TipoMantenimientoVista.php"><i class="ti ti-adjustments"></i><span>Sistema</span></a></li><?php } ?>
          <?php if (permiso("M34")) { ?><li><a class="sb-link" href="PresupuestoFlota.php"><i class="ti ti-calculator"></i><span>Presupuesto</span></a></li><?php } ?>
          <?php if (permiso("M35", "M36")) { ?><li><a class="sb-link" href="AprobacionPresupuestoFlota.php"><i class="ti ti-circle-check"></i><span>Aprobación</span></a></li><?php } ?>
        </ul>
      </li><?php } ?>

      <?php if (permiso("M29", "M30", "M37", "MI1", "M40", "M44")) { ?>
      <li class="sb-group">
        <button type="button" class="sb-group-toggle" aria-expanded="false"><i class="ti ti-device-desktop"></i><span>Gestión TI</span><i class="ti ti-chevron-right sb-caret"></i></button>
        <ul class="sb-sub">
          <?php if (permiso("MI1")) { ?><li><a class="sb-link" href="ItemsVista.php"><i class="ti ti-list"></i><span>Item Presupuesto</span></a></li><?php } ?>
          <?php if (permiso("M29")) { ?><li><a class="sb-link" href="PresupuestoVista.php"><i class="ti ti-calculator"></i><span>Presupuesto</span></a></li><?php } ?>
          <?php if (permiso("M37")) { ?><li><a class="sb-link" href="ComprasVista.php"><i class="ti ti-shopping-cart"></i><span>Compras</span></a></li><?php } ?>
          <?php if (permiso("M30")) { ?><li><a class="sb-link" href="EjecucionPresupuesto.php"><i class="ti ti-report-money"></i><span>Gestión Gasto</span></a></li><?php } ?>
          <?php if (permiso("M40")) { ?><li><a class="sb-link" href="ReporteAsistencial.php"><i class="ti ti-report"></i><span>Reporte Asistencial</span></a></li><?php } ?>
          <?php if (permiso("M44")) { ?><li><a class="sb-link" href="InventarioSoftwareVista.php"><i class="ti ti-apps"></i><span>Inventario Software</span></a></li><?php } ?>
        </ul>
      </li><?php } ?>
    </ul>
  </nav>
  <div class="sb-pie">© <?php echo date('Y'); ?> Regency Services</div>
</aside>
<div class="sb-backdrop" id="sb-backdrop"></div>

<div id="wrapper">

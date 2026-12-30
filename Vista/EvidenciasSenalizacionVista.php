<?php
session_start();
if(isset($_SESSION['IdUsuarios'])){
$modulosAcceso=explode(",",$_SESSION['perfil']);
if(in_array("M46",$modulosAcceso)){
include('header.php');
?>
<link href="../public/css/senalizacion.css?v=6" rel="stylesheet">

<div id="page-content-wrapper">
<div class="snl-page">

  <div class="snl-head">
    <div>
      <h1><i class="ti ti-camera"></i> Evidencias de señalización</h1>
      <p>Registro fotográfico de cada señal instalada en los puntos críticos.</p>
    </div>
    <?php if(in_array("M45",$modulosAcceso)){ ?>
    <div class="snl-head-acciones">
      <a class="snl-btn snl-btn-sec" href="SenalizacionVista.php"><i class="ti ti-road-sign"></i> Ir a Señalización</a>
    </div>
    <?php } ?>
  </div>

  <div class="snl-card">
    <div class="snl-selector">
      <div class="snl-campo">
        <label for="filtro-estado">Estado</label>
        <select class="form-control" id="filtro-estado">
          <option value="TODOS">Todos</option>
          <option value="PENDIENTE">Pendientes</option>
          <option value="FINALIZADO">Finalizados</option>
        </select>
      </div>
      <div class="snl-campo">
        <label for="sel-senalizacion">Punto crítico</label>
        <select class="form-control" id="sel-senalizacion" style="width:100%"></select>
      </div>
    </div>
  </div>

  <div id="panel-registro" style="display:none">
    <div class="snl-card">
      <div class="snl-resumen" id="resumen-registro"></div>
    </div>

    <div class="snl-card">
      <div class="snl-form-seccion" style="margin-bottom:0">
        <h3><i class="ti ti-traffic-cone"></i> Señales requeridas en este punto</h3>
        <div id="requeridas"></div>
      </div>
    </div>

    <div id="lista-senales"></div>
  </div>

  <div class="snl-card snl-vacio" id="sin-seleccion">
    <i class="ti ti-photo-search"></i>
    Selecciona un punto crítico para ver sus señales y cargar las fotos de cada una.
  </div>

</div>
</div>

<!-- Modal ver foto -->
<div class="modal fade" id="modal-foto" tabindex="-1" role="dialog" aria-labelledby="modal-foto-titulo" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modal-foto-titulo">Evidencia</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <img id="foto-grande" alt="Evidencia">
        <div class="snl-campo" style="margin-top:14px">
          <label for="foto-descripcion">Descripción</label>
          <input type="text" class="form-control" id="foto-descripcion" maxlength="500">
        </div>
        <small class="text-muted" id="foto-meta"></small>
      </div>
      <div class="modal-footer">
        <button type="button" class="snl-btn snl-btn-sec snl-btn-peligro" id="btnEliminarFoto" style="margin-right:auto"><i class="ti ti-trash"></i> Eliminar</button>
        <a class="snl-btn snl-btn-sec" id="btnDescargarFoto" href="#"><i class="ti ti-download"></i> Descargar</a>
        <button type="button" class="snl-btn snl-btn-primario" id="btnGuardarFoto"><i class="ti ti-device-floppy"></i> Guardar descripción</button>
      </div>
    </div>
  </div>
</div>

<?php include('footer.php'); ?>
<script>var ID_INICIAL = <?php echo isset($_GET['id']) ? (int)$_GET['id'] : 0; ?>;</script>
<script type="text/javascript" src="../Ajax/EvidenciasSenalizacionAjax.js?v=6"></script>
<?php
}else{
  echo "<script>window.location.replace('login.php');</script>";
}
}else{
  echo "<script>window.location.replace('login.php');</script>";
}
?>
